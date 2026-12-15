import React, { PropsWithChildren } from 'react';
import PortalFrame from '@/components/portal/PortalFrame';

/** Layout console administrasi dengan navigasi dan aksen yang berbeda dari User. */
export default function AdminLayout({ children, title = 'Dashboard' }: PropsWithChildren<{ title?: string }>) {
    return <PortalFrame role="admin" title={title}>{children}</PortalFrame>;
}
