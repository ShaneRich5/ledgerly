import { Head, Link, router } from '@inertiajs/react';
import { createAiPlugin } from '@puckeditor/plugin-ai';
import '@puckeditor/plugin-ai/styles.css';
import { Puck, usePuck, type Data } from '@puckeditor/core';
import '@puckeditor/core/puck.css';
import { ExternalLink } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { createPageConfig } from '@/lib/page-blocks';
import organizations from '@/routes/organizations';
import type { Organization, PageData } from '@/types';

type WebpageProps = {
    id: string;
    slug: string;
    title: string | null;
    is_home: boolean;
    draft_content: Data | null;
    published_at: string | null;
    has_unpublished_changes: boolean;
};

const emptyPage: Data = { content: [], root: { props: {} } };

// By default the plugin posts to /api/puck/chat on this origin, which Laravel
// proxies to Puck Cloud with the API key attached. Setting VITE_PUCK_AI_HOST
// points it at the Node service in services/puck-ai instead, which is the
// fallback for anything the proxy can't do (custom agent tools). This must be
// the full chat endpoint URL, not just the service's origin — the plugin
// treats `host` as the exact chat request URL and derives sibling endpoints
// (e.g. /attachments) by appending to it directly.
const aiHost = import.meta.env.VITE_PUCK_AI_HOST as string | undefined;

function csrfToken(): string {
    const cookie = document.cookie
        .split('; ')
        .find((entry) => entry.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.split('=')[1]) : '';
}

const aiPlugin = createAiPlugin({
    // Shows the assembly/design toggle in the AI chat panel. The backend
    // (Laravel proxy or the Node sidecar) decides whether design mode is
    // actually honored and disallows generated <script> content either way.
    designMode: true,
    ...(aiHost ? { host: aiHost } : {}),
    // Same-origin requests go through Laravel's web middleware, so they carry
    // the session cookie and need the CSRF token the plugin's fetch omits.
    ...(aiHost
        ? {}
        : {
              credentials: 'same-origin' as const,
              headers: { 'X-XSRF-TOKEN': csrfToken() },
          }),
});

export default function OrganizationPage({
    organization,
    webpage,
    pageData,
    publicUrl,
}: {
    organization: Organization;
    webpage: WebpageProps;
    pageData: PageData;
    publicUrl: string;
}) {
    const config = useMemo(() => createPageConfig(pageData), [pageData]);
    const [saving, setSaving] = useState(false);

    const routeParams = {
        organization: organization.slug,
        webpage: webpage.id,
    };

    const saveDraft = (data: Data, then?: () => void) => {
        setSaving(true);

        router.patch(
            organizations.pages.update(routeParams).url,
            { draft_content: data, title: webpage.title },
            {
                preserveScroll: true,
                onSuccess: () => then?.(),
                onFinish: () => setSaving(false),
            },
        );
    };

    const publish = (data: Data) => {
        saveDraft(data, () =>
            router.post(
                organizations.pages.publish(routeParams).url,
                {},
                { preserveScroll: true },
            ),
        );
    };

    return (
        <>
            <Head title={`${organization.name} — ${webpage.title ?? 'Page'}`} />

            <div className="flex h-full flex-col">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3">
                    <div className="flex items-center gap-3">
                        <h1 className="font-medium">
                            {webpage.title ?? 'Untitled page'}
                        </h1>

                        {webpage.is_home && (
                            <Badge variant="outline">Home</Badge>
                        )}

                        {webpage.published_at ? (
                            <Badge variant="secondary">
                                {webpage.has_unpublished_changes
                                    ? 'Live, with unpublished edits'
                                    : 'Live'}
                            </Badge>
                        ) : (
                            <Badge variant="outline">Not published yet</Badge>
                        )}
                    </div>

                    <div className="flex items-center gap-2">
                        {webpage.published_at && (
                            <Button variant="ghost" size="sm" asChild>
                                <a
                                    href={publicUrl}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <ExternalLink className="h-4 w-4" />
                                    View live page
                                </a>
                            </Button>
                        )}

                        <Button variant="ghost" size="sm" asChild>
                            <Link
                                href={organizations.pages.index(
                                    organization.slug,
                                )}
                            >
                                Back to pages
                            </Link>
                        </Button>
                    </div>
                </div>

                <div className="min-h-[70vh] flex-1">
                    <Puck
                        config={config}
                        data={webpage.draft_content ?? emptyPage}
                        iframe={{ enabled: false }}
                        plugins={[aiPlugin]}
                        overrides={{
                            headerActions: () => (
                                <PageActions
                                    saving={saving}
                                    isPublished={webpage.published_at !== null}
                                    onSaveDraft={saveDraft}
                                    onPublish={publish}
                                    onUnpublish={() =>
                                        router.delete(
                                            organizations.pages.unpublish(
                                                routeParams,
                                            ).url,
                                            { preserveScroll: true },
                                        )
                                    }
                                />
                            ),
                        }}
                    />
                </div>
            </div>
        </>
    );
}

OrganizationPage.layout = (props: {
    organization: Organization;
    webpage: WebpageProps;
}) => ({
    breadcrumbs: [
        { title: 'Businesses', href: organizations.index() },
        {
            title: props.organization.name,
            href: organizations.edit(props.organization.slug),
        },
        {
            title: 'Pages',
            href: organizations.pages.index(props.organization.slug),
        },
        {
            title: props.webpage.title ?? 'Untitled page',
            href: organizations.pages.edit({
                organization: props.organization.slug,
                webpage: props.webpage.id,
            }),
        },
    ],
});

function PageActions({
    saving,
    isPublished,
    onSaveDraft,
    onPublish,
    onUnpublish,
}: {
    saving: boolean;
    isPublished: boolean;
    onSaveDraft: (data: Data) => void;
    onPublish: (data: Data) => void;
    onUnpublish: () => void;
}) {
    const { appState } = usePuck();
    const data = appState.data;

    return (
        <div className="flex items-center gap-2">
            {isPublished && (
                <Button variant="ghost" size="sm" onClick={onUnpublish}>
                    Unpublish
                </Button>
            )}

            <Button
                variant="secondary"
                size="sm"
                disabled={saving}
                onClick={() => onSaveDraft(data)}
            >
                Save draft
            </Button>

            <Button size="sm" disabled={saving} onClick={() => onPublish(data)}>
                {isPublished ? 'Publish changes' : 'Publish'}
            </Button>
        </div>
    );
}
