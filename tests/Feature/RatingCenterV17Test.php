<?php

namespace Tests\Feature;

use App\Jobs\RefreshUserRecommendations;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Isolated SQLite fixture. Never migrates or clears the project's normal database. */
final class RatingCenterV17Test extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (!in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('pdo_sqlite required for isolated in-memory fixture.');
        }
        config([
            'database.connections.nr17_fixture' => ['driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true],
            'database.default'=>'nr17_fixture', 'cache.default'=>'array', 'session.driver'=>'array', 'queue.default'=>'database',
        ]);
        DB::purge('nr17_fixture');
        DB::setDefaultConnection('nr17_fixture');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        Schema::connection('nr17_fixture')->create('anime', function (Blueprint $t) {
            $t->id(); $t->string('slug'); $t->string('title_romaji'); $t->string('title_english')->nullable(); $t->string('cover_url')->nullable();
            $t->boolean('is_published')->default(true); $t->boolean('is_adult')->default(false); $t->string('audience_rating')->default('TEEN');
            $t->decimal('community_rating',5,2)->nullable(); $t->integer('community_rating_count')->default(0); $t->softDeletes(); $t->timestamps();
        });
        Schema::connection('nr17_fixture')->create('user_ratings', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id'); $t->unsignedBigInteger('anime_id'); $t->integer('rating'); $t->timestamps(); $t->unique(['user_id','anime_id']);
        });
        foreach ([1,2,3,4] as $id) {
            DB::table('anime')->insert(['id'=>$id,'slug'=>'fixture-'.$id,'title_romaji'=>'Fixture '.$id,'is_published'=>$id!==3,'is_adult'=>$id===4]);
        }
        DB::table('user_ratings')->insert(['user_id'=>99,'anime_id'=>1,'rating'=>6]);
        Queue::fake();
    }

    private function account(string $role='user'): User
    {
        $user = new User();
        $user->forceFill(['id'=>10,'name'=>'Fixture','email'=>'fixture@example.invalid','role'=>$role,'is_active'=>true]);
        return $user;
    }

    private function saveRows(array $ratings)
    {
        return $this->actingAs($this->account())->from('/user/rating-center')->post('/user/rating-center', ['ratings'=>$ratings,'user_id'=>99]);
    }

    public function test_batch_writes_only_own_ratings_updates_aggregate_and_dispatches_once(): void
    {
        $this->saveRows([['anime_id'=>2,'rating'=>7],['anime_id'=>1,'rating'=>10]])->assertRedirect('/user/rating-center')->assertSessionHas('rating_center_v17_result.changed',2);
        $this->assertSame(10, (int) DB::table('user_ratings')->where(['user_id'=>10,'anime_id'=>1])->value('rating'));
        $this->assertSame(6, (int) DB::table('user_ratings')->where(['user_id'=>99,'anime_id'=>1])->value('rating'));
        $this->assertSame(8.0, (float) DB::table('anime')->where('id',1)->value('community_rating'));
        $this->assertSame(2, (int) DB::table('anime')->where('id',1)->value('community_rating_count'));
        Queue::assertPushed(RefreshUserRecommendations::class, 1);
        Queue::assertPushedOn('recommendations', RefreshUserRecommendations::class);
    }

    public function test_same_rating_is_noop(): void
    {
        DB::table('user_ratings')->insert(['user_id'=>10,'anime_id'=>1,'rating'=>8]);
        $this->saveRows([['anime_id'=>1,'rating'=>8]])->assertSessionHas('rating_center_v17_result.changed',0);
        Queue::assertNothingPushed();
    }

    public function test_rating_range_duplicates_and_unavailable_items_are_rejected_atomically(): void
    {
        $this->saveRows([['anime_id'=>1,'rating'=>11]])->assertSessionHasErrors('ratings.0.rating');
        $this->saveRows([['anime_id'=>1,'rating'=>7],['anime_id'=>1,'rating'=>8]])->assertSessionHasErrors();
        foreach ([3,4,999] as $unavailable) {
            $this->saveRows([['anime_id'=>1,'rating'=>8],['anime_id'=>$unavailable,'rating'=>9]])->assertSessionHasErrors('ratings');
        }
        $this->assertSame(0, DB::table('user_ratings')->where('user_id',10)->count());
        Queue::assertNothingPushed();
    }

    public function test_guest_and_admin_cannot_write(): void
    {
        $data = ['ratings'=>[['anime_id'=>1,'rating'=>8]]];
        $this->postJson('/user/rating-center',$data)->assertUnauthorized();
        $this->actingAs($this->account('admin'))->postJson('/user/rating-center',$data)->assertForbidden();
        Queue::assertNothingPushed();
    }
}
