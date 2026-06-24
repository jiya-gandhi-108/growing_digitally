# Chatbot Setup

The chatbot widget is now loaded from `includes/footer.php`, so it appears on every public page that uses the shared footer.

## How It Works

- Frontend UI: `assets/css/main.css` and `assets/js/main.js`
- Backend endpoint: `ajax/chatbot.php`
- Agency context: pulled from your database settings, active services, active pricing plans, and contact details
- AI provider: OpenAI Responses API when `OPENAI_API_KEY` is configured
- Fallback: helpful rule-based replies if the API key is missing or the AI request fails

## Add Your API Key

Set this environment variable on your hosting server:

```bash
OPENAI_API_KEY=your_api_key_here
```

Optional:

```bash
OPENAI_MODEL=gpt-4.1-mini
```

Do not paste the API key into JavaScript, HTML, or a public file.

## How To Give It More Context

The chatbot already reads:

- `settings.site_name`
- `settings.footer_about`
- `settings.contact_email`
- `settings.contact_phone`
- active rows from `services`
- active rows from `pricing_plans`
- active rows from `chatbot_context`

To make it smarter, go to:

```text
/admin/chatbot.php
```

From there you can add:

- FAQs
- article summaries
- PDF knowledge
- service details
- pricing notes
- payment/refund policy notes
- lead qualification scripts

For PDFs, upload the PDF and paste the useful text into the content box. The free version stores the PDF file, but it does not automatically read PDF text.

Keep your database records accurate and detailed. Add clear service descriptions, package details, timelines, FAQs, refund/payment terms, ideal customer types, and lead qualification questions.

For deeper context, edit the `$system_prompt` section in `ajax/chatbot.php`. Add business rules like:

- preferred tone
- services you do and do not offer
- starting prices
- turnaround times
- industries you specialize in
- what information to collect from visitors
- when to ask visitors to book a free audit

## Training vs Context

For this type of website chatbot, you usually do not need to train a new model. Start by giving the chatbot strong context in the prompt and database. If you later have hundreds of FAQs, case studies, service docs, and sales scripts, the next upgrade should be retrieval: store those documents and let the chatbot search them before replying.

## Chatbot Dashboard

The admin dashboard now has a separate Chatbot section:

```text
/admin/chatbot.php
```

It shows:

- visitor chat sessions
- full chat messages
- captured name, company, email, phone, service needed, budget, and notes
- status control: new, reviewed, qualified, closed, spam
- context manager for FAQs, articles, PDFs, and notes

The chatbot creates its database tables automatically when the chat endpoint or dashboard runs. If your hosting blocks automatic table creation, import the chatbot tables from `database.sql`.
