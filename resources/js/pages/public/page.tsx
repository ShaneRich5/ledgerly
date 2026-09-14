import { Head, Link } from '@inertiajs/react';
import { Render, type Data } from '@puckeditor/core';
import { useMemo } from 'react';
import { createPageConfig } from '@/lib/page-blocks';
import organizations from '@/routes/organizations';
import type { Organization, PageData } from '@/types';

export default function PublicPage({
    organization,
    title,
    content,
    pageData,
    canEdit,
}: {
    organization: Organization;
    title: string | null;
    content: Data | null;
    pageData: PageData;
    canEdit: boolean;
}) {
    const config = useMemo(() => createPageConfig(pageData), [pageData]);

    return (
        <>
            <Head title={title ?? organization.name} />

            <div className="min-h-screen bg-white text-neutral-900">
                {canEdit && (
                    <div className="border-b bg-neutral-50 px-4 py-2 text-center text-sm">
                        You're viewing your live page.{' '}
                        <Link
                            href={organizations.page.edit(organization.slug)}
                            className="underline"
                        >
                            Edit it
                        </Link>
                    </div>
                )}

                <main className="mx-auto max-w-2xl px-4 py-10">
                    {content ? (
                        <Render config={config} data={content} />
                    ) : (
                        <p className="text-neutral-500">
                            This page has no content yet.
                        </p>
                    )}
                </main>
            </div>
        </>
    );
}
