import type { ArrayField, Config } from '@puckeditor/core';

type Action = { label: string; href: string };
type Highlight = { title: string; detail: string };

export type ServiceProps = {
    SiteLinks: { title: string; links: Action[] };
    Spotlight: {
        anchor: string;
        eyebrow: string;
        title: string;
        text: string;
        image: string;
        alt: string;
        monogram: string;
        actions: Action[];
        style: 'intro' | 'section' | 'banner';
    };
    Highlights: {
        anchor: string;
        title: string;
        items: Highlight[];
        layout: 'grid' | 'steps';
    };
};

const links: ArrayField<Action[]> = {
    type: 'array',
    arrayFields: {
        label: { type: 'text' },
        href: { type: 'text', label: 'HTTPS URL or #section' },
    },
    getItemSummary: (item) => item.label || 'Link',
    defaultItemProps: { label: 'Learn more', href: '' },
};

const anchor = { type: 'text', label: 'Section ID (e.g. about)' } as const;

function targetId(value: string) {
    return /^[a-z][a-z0-9-]*$/i.test(value) ? 'section-' + value : undefined;
}

function secureUrl(value: string) {
    if (typeof value !== 'string' || !URL.canParse(value)) return;
    const url = new URL(value);
    if (url.protocol === 'https:' && !url.username && !url.password)
        return url.href;
}

function Actions({
    items,
    buttons = false,
}: {
    items: Action[];
    buttons?: boolean;
}) {
    return (
        <div className="flex flex-wrap items-center gap-4 text-sm font-medium">
            {items.map(({ label, href }, index) => {
                const section = href?.startsWith('#') && targetId(href.slice(1));
                const destination = section ? '#' + section : secureUrl(href);
                if (!destination || !label) return null;
                return (
                    <a
                        key={index}
                        href={destination}
                        target={section ? undefined : '_blank'}
                        rel="noopener noreferrer"
                        className={
                            buttons && index === 0
                                ? 'rounded-lg bg-emerald-950 px-5 py-3 text-white hover:bg-emerald-800'
                                : 'underline-offset-4 hover:underline'
                        }
                    >
                        {label}
                        {!section && <span aria-hidden="true"> ↗︎</span>}
                    </a>
                );
            })}
        </div>
    );
}

export const serviceBlocks: Config<ServiceProps>['components'] = {
    SiteLinks: {
        label: 'Site links',
        fields: { title: { type: 'text' }, links },
        defaultProps: { title: 'Your business', links: [] },
        render: ({ title, links }) => (
            <nav
                aria-label={title}
                className="flex flex-wrap items-center justify-between gap-4 border-y border-neutral-200 py-5"
            >
                <span className="font-serif text-xl">{title}</span>
                <Actions items={links} />
            </nav>
        ),
    },
    Spotlight: {
        label: 'Spotlight',
        fields: {
            style: {
                type: 'select',
                options: [
                    { label: 'Page introduction', value: 'intro' },
                    { label: 'Section', value: 'section' },
                    { label: 'Banner', value: 'banner' },
                ],
            },
            anchor,
            eyebrow: { type: 'text' },
            title: { type: 'text' },
            text: { type: 'textarea' },
            image: { type: 'text', label: 'Image (HTTPS URL)' },
            alt: { type: 'text', label: 'Image description' },
            monogram: { type: 'text', label: 'Initials if no image' },
            actions: links,
        },
        defaultProps: {
            style: 'section',
            anchor: '',
            eyebrow: '',
            title: 'About us',
            text: '',
            image: '',
            alt: '',
            monogram: '',
            actions: [],
        },
        render: ({
            style,
            anchor,
            eyebrow,
            title,
            text,
            image,
            alt,
            monogram,
            actions,
        }) => {
            const Heading = style === 'intro' ? 'h1' : 'h2';
            const src = secureUrl(image);
            return (
                <section
                    id={targetId(anchor)}
                    className={
                        style === 'banner'
                            ? 'my-6 rounded-xl bg-emerald-50 p-7 text-emerald-950'
                            : 'scroll-mt-4 py-10'
                    }
                >
                    <div className="flex flex-wrap items-center gap-8">
                        <div className="min-w-0 flex-1 basis-80 space-y-5 wrap-anywhere">
                            {eyebrow && (
                                <p className="text-xs font-semibold tracking-widest uppercase">
                                    {eyebrow}
                                </p>
                            )}
                            <Heading
                                className={
                                    style === 'intro'
                                        ? 'max-w-[20ch] font-serif text-5xl text-balance text-emerald-950'
                                        : 'font-serif text-3xl'
                                }
                            >
                                {title}
                            </Heading>
                            {text && (
                                <p className="max-w-prose leading-relaxed whitespace-pre-line">
                                    {text}
                                </p>
                            )}
                            {actions.length > 0 && (
                                <Actions items={actions} buttons />
                            )}
                        </div>
                        {!src && monogram && (
                            <div
                                aria-hidden="true"
                                className="grid aspect-[4/3] min-w-0 flex-1 basis-72 place-items-center rounded-xl bg-emerald-950 font-serif text-6xl text-emerald-100"
                            >
                                <span className="grid size-40 place-items-center rounded-full border border-emerald-100/50 italic">
                                    {monogram.slice(0, 3)}
                                </span>
                            </div>
                        )}
                        {src && (
                            <img
                                className="aspect-[4/3] min-w-0 flex-1 basis-72 rounded-xl object-cover"
                                src={src}
                                alt={alt}
                                referrerPolicy="no-referrer"
                            />
                        )}
                    </div>
                </section>
            );
        },
    },
    Highlights: {
        label: 'Highlights',
        fields: {
            anchor,
            title: { type: 'text' },
            layout: {
                type: 'radio',
                options: [
                    { label: 'Grid', value: 'grid' },
                    { label: 'Steps', value: 'steps' },
                ],
            },
            items: {
                type: 'array',
                arrayFields: {
                    title: { type: 'text' },
                    detail: { type: 'textarea' },
                },
                defaultItemProps: { title: 'New item', detail: '' },
                getItemSummary: (item) => item.title,
            },
        },
        defaultProps: {
            anchor: '',
            title: 'Services',
            layout: 'grid',
            items: [],
        },
        render: ({ anchor, title, layout, items }) => {
            const List = layout === 'steps' ? 'ol' : 'ul';
            return (
                <section id={targetId(anchor)} className="scroll-mt-4 py-8">
                    <h2 className="mb-6 font-serif text-3xl">{title}</h2>
                    <List className="grid grid-cols-[repeat(auto-fit,minmax(min(100%,15rem),1fr))] gap-5">
                        {items.map((item, i) => (
                            <li
                                key={i}
                                className="border-t border-neutral-200 pt-4 wrap-anywhere"
                            >
                                {layout === 'steps' && (
                                    <span className="text-sm text-emerald-800">
                                        Step {i + 1}
                                    </span>
                                )}
                                <h3 className="font-semibold">{item.title}</h3>
                                {item.detail && (
                                    <p className="mt-2 text-neutral-600">
                                        {item.detail}
                                    </p>
                                )}
                            </li>
                        ))}
                    </List>
                </section>
            );
        },
    },
};
