import React, { PropsWithChildren } from 'react';
import PortalFrame from '@/components/portal/PortalFrame';

/** Layout khusus pengguna. Tidak digunakan oleh Guest dan Admin. */
export default function UserLayout({ children, title = 'Dashboard' }: PropsWithChildren<{ title?: string }>) {
    return <PortalFrame role="user" title={title}>{children}</PortalFrame>;
}
