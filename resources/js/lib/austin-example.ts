import type { Data } from '@puckeditor/core';
import type { ServiceProps } from '@/lib/service-blocks';

const book = {
    label: 'Book an appointment',
    href: 'https://www.halaxy.com/profile/dr-gerren-austin/psychiatrist/1807579?clinic=1382567',
};
const message = {
    label: 'Message on WhatsApp',
    href: 'https://wa.me/18765453882',
};
const section = {
    monogram: '',
    image: '',
    alt: '',
    eyebrow: '',
    actions: [],
};

export const austinExample: Data<ServiceProps> = {
    root: { props: {} },
    content: [
        {
            type: 'SiteLinks',
            props: {
                id: 'links-top',
                title: 'Austin Psychiatry',
                links: [
                    { label: 'About', href: '#about' },
                    { label: 'Services', href: '#services' },
                    { label: 'Getting started', href: '#steps' },
                    book,
                ],
            },
        },
        {
            type: 'Spotlight',
            props: {
                ...section,
                id: 'intro',
                monogram: 'GA',
                alt: 'Dr Gerren Austin',
                style: 'intro',
                anchor: 'welcome',
                eyebrow: 'Virtual consultations · Jamaica',
                title: 'Psychiatric care that meets you where you are.',
                text: 'Dr Gerren Austin, MBBS, DM (Psychiatry)\nConsultant Psychiatrist · Adults across Jamaica',
                actions: [book, message],
            },
        },
        {
            type: 'Highlights',
            props: {
                id: 'commitments',
                anchor: 'commitments',
                title: 'Our commitments to you',
                layout: 'grid',
                items: [
                    { title: 'Confidential care', detail: '' },
                    { title: 'Virtual consultations', detail: '' },
                    { title: 'Evidence-based treatment', detail: '' },
                    { title: 'Judgment-free support', detail: '' },
                ],
            },
        },
        {
            type: 'Spotlight',
            props: {
                ...section,
                id: 'profile',
                style: 'section',
                anchor: 'about',
                title: 'Meet Dr Gerren Austin',
                text: 'Dr Gerren Austin is a consultant psychiatrist offering virtual consultations to adults across Jamaica.',
                alt: 'Dr Gerren Austin',
            },
        },
        {
            type: 'Highlights',
            props: {
                id: 'services',
                anchor: 'services',
                title: 'Areas of support',
                layout: 'grid',
                items: [
                    { title: 'Mood and anxiety disorders', detail: '' },
                    { title: 'Psychotic disorders', detail: '' },
                    { title: 'Addiction and substance use', detail: '' },
                    { title: 'Sleep difficulties', detail: '' },
                    {
                        title: 'Physician and medical trainee mental health',
                        detail: '',
                    },
                ],
            },
        },
        {
            type: 'Highlights',
            props: {
                id: 'steps',
                anchor: 'steps',
                layout: 'steps',
                title: 'Getting started',
                items: [
                    {
                        title: 'Book online',
                        detail: 'Choose an appointment on Halaxy.',
                    },
                    { title: 'Receive confirmation', detail: '' },
                    { title: 'Meet virtually', detail: '' },
                ],
            },
        },
        {
            type: 'Spotlight',
            props: {
                ...section,
                id: 'appointment',
                anchor: 'booking',
                title: 'Ready to take the first step?',
                style: 'banner',
                text: 'Appointments by booking only.',
                actions: [book, message],
            },
        },
        {
            type: 'SiteLinks',
            props: {
                id: 'links-bottom',
                title: 'Austin Psychiatry',
                links: [{ label: 'Back to top', href: '#welcome' }],
            },
        },
    ],
};
