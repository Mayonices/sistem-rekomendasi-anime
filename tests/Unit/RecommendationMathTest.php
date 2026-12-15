<?php
namespace Tests\Unit;
use PHPUnit\Framework\TestCase;
use App\Services\Recommendation\Math;
class RecommendationMathTest extends TestCase
{
    public function test_pearson_correlation_on_shared_ratings(): void
    {
        $a=[1=>9,2=>7,3=>5]; $b=[1=>8,2=>7,3=>6,4=>9];
        $result=Math::pearson($a,$b,3);
        $this->assertSame(3,$result['common']);
        $this->assertEqualsWithDelta(1.0,$result['similarity'],0.000001);
    }
    public function test_negative_correlation(): void
    {
        $result=Math::pearson([1=>9,2=>7,3=>5],[1=>5,2=>7,3=>9],3);
        $this->assertEqualsWithDelta(-1.0,$result['similarity'],0.000001);
    }
    public function test_insufficient_overlap_and_zero_variance(): void
    {
        $this->assertNull(Math::pearson([1=>9,2=>8],[1=>7,2=>6],3));
        $this->assertNull(Math::pearson([1=>7,2=>7,3=>7],[1=>6,2=>7,3=>8]));
    }
    public function test_cosine_vectors(): void
    {
        $this->assertEqualsWithDelta(1.0,Math::cosine(['a'=>1,'b'=>2],['a'=>2,'b'=>4]),0.000001);
        $this->assertEqualsWithDelta(0.0,Math::cosine(['a'=>1],['b'=>1]),0.000001);
    }
}
