import { serve } from '@hono/node-server';
import { puckHandler } from '@puckeditor/cloud-client';
import { Hono } from 'hono';
import { cors } from 'hono/cors';

const port = Number(process.env.PORT ?? 8788);
const allowedOrigin = process.env.APP_URL ?? 'http://localhost:8000';

const defaultContext = `
This page is a public listing for a small business such as a food truck,
pop-up, bakery or cafe. The reader is a customer deciding whether to visit.
Write plainly, avoid marketing jargon, and keep pages short. Opening hours and
locations are pulled from the business's own records, so never invent them.
`.trim();

if (!process.env.PUCK_API_KEY) {
    console.error(
        'PUCK_API_KEY is not set. Copy .env.example to .env in services/puck-ai and add your Puck Cloud key.',
    );
    process.exit(1);
}

const app = new Hono();

// The editor runs on the Laravel origin, so the browser calls this service
// cross-origin. Only the app origin may reach it.
app.use(
    '/api/puck/*',
    cors({
        origin: allowedOrigin,
        allowMethods: ['GET', 'POST', 'OPTIONS'],
        // The plugin sends both of these on every chat request, not just the
        // one it's named after — both must be allowed or the browser's actual
        // preflight fails even though a manual one restricted to Content-Type
        // would appear to succeed.
        allowHeaders: [
            'Content-Type',
            'Puck-Api-Version',
            'X-Puck-Plugin-Ai-Version',
        ],
    }),
);

app.all('/api/puck/*', (c) =>
    puckHandler(c.req.raw, {
        ai: {
            context: process.env.PUCK_AI_CONTEXT ?? defaultContext,
            // Design mode lets the agent invent new component types instead of
            // sticking to our five blocks. `scripts` stays off regardless: a
            // generated <script> would run on the public page we serve to
            // customers, which is an XSS vector we do not want to open.
            designMode: { allowed: true, scripts: false },
        },
    }),
);

app.get('/health', (c) => c.json({ ok: true }));

serve({ fetch: app.fetch, port }, () => {
    console.log(`Puck AI proxy listening on http://localhost:${port}`);
    console.log(`Allowing requests from ${allowedOrigin}`);
});
