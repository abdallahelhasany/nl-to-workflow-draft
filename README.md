# NL-to-Workflow Draft

Turn a plain-language request, in Arabic or English, into an editable workflow: a trigger, ordered steps with their conditions and approvers, a preview against a sample input, and a saved definition you can list and open later.

> **حجز عملية من كلام عادي**: المستخدم يكتب اللي عايزه بالعامية أو الإنجليزي، النظام يقترح خطوات وموافقات، والمستخدم يعدّل ويحفظ.

Built with Laravel 13 and PHP 8.3. The demo runs on sqlite; migrations stay MySQL-compatible.

## What it does

- **Draft from a sentence.** `any invoice over 5000 needs my approval then finance checks it` becomes three steps in order: a condition on the amount, an approval, and a task for finance. The same works for `لما عميل جديد يسجل، ابعتله رسالة ترحيب وبعد يومين كلمه`.
- **Edit before saving.** Reorder, add, delete and change steps; rename the workflow and its trigger. Everything saves immediately.
- **It shows what it did not understand.** Phrases that produced no step, and words outside the vocabulary, are listed with your exact wording and a "Mark as handled" action. A step extracted with low confidence is flagged for review with the reason, instead of being passed off as understood.
- **Preview a real input.** Give an amount, a quantity or a requester role and see the trace: which condition matched, which approver is waiting, what the delays do to the clock, and where the flow stops.
- **Saved workflows are real records.** They appear in the workflow list, open read-only, can be archived and restored, and every step keeps the words that produced it.

## Screenshots

| | |
|---|---|
| ![Dashboard](docs/screenshots/01-dashboard.png) | ![Draft editor with an unparsed phrase](docs/screenshots/02-draft-editor-unparsed.png) |
| ![Preview above the threshold](docs/screenshots/04-workflow-preview-6000.png) | ![Preview below the threshold](docs/screenshots/05-workflow-preview-3000.png) |

More in `docs/screenshots/`: an Arabic draft, the Arabic workflow view, the workflow list and the drafts list.

## The drafter, honestly

Extraction sits behind one interface, `App\Services\Drafting\WorkflowDrafter`, with two implementations:

| Implementation | What it is | Used by the demo |
|---|---|---|
| `LocalRuleDrafter` | A deterministic, offline, bilingual rule-based parser. A lexicon of triggers, actions, approvers, comparators and durations, matched clause by clause. No model, no network, no randomness. | **Yes** |
| `OpenAiCompatibleDrafter` | A real HTTP adapter for any OpenAI-compatible `/chat/completions` endpoint, asking for a JSON object and validating what comes back. | No, never called in the demo |

The local parser is not a language model and the README will not pretend otherwise: it recognises a fixed bilingual vocabulary and reports everything else as unparsed. The HTTP adapter is not a stub either: it sends a real request, and a failure, a non-JSON answer or a missing key is surfaced to the user as an error rather than turned into a made-up draft.

Switch drivers with environment variables only:

```dotenv
WORKFLOW_DRAFTER=http
WORKFLOW_DRAFTER_BASE_URL=https://api.openai.com/v1
WORKFLOW_DRAFTER_API_KEY=sk-...
WORKFLOW_DRAFTER_MODEL=gpt-4o-mini
```

With `WORKFLOW_DRAFTER=local` (the default) nothing leaves the machine. `tests/Feature/HttpDrafterTest.php` asserts the request shape against a faked HTTP client and also asserts that the local driver sends no HTTP request at all.

### What the local parser understands

| | Examples |
|---|---|
| Trigger phrases (start of a clause) | `when`, `whenever`, `once`, `if`, `as soon as`, `لما`, `عندما`, `إذا`, `لو`, `بمجرد`, `حالما` |
| Entities that name the trigger | invoice, order, ticket, customer, payment, leave, contract, refund, employee, expense, with Arabic equivalents (`فاتورة`, `تذكرة`, `عميل`, `دفعة`, `إجازة`, `عقد`, `استرجاع`, `موظف`, `مصروف`) |
| Conditions | `over`, `above`, `more than`, `at least`, `under`, `less than`, `at most`, `5000 or more`, `أكتر من`, `أقل من`, `على الأقل`, `فوق` |
| Approvers and assignees | `my approval`, finance, manager, HR, legal, executive, team, requester, customer (`موافقة`, `المالية`, `المدير`, `الموارد البشرية`, `القانونية`, `الفريق`) |
| Notifications | send, notify, message, email, SMS, WhatsApp, Slack (`ابعت`, `بلغ`, `رسالة`, `إيميل`, `واتساب`), with message kinds such as welcome or reminder |
| Tasks | task, assign, review, check, verify, call, follow up (`مهمة`, `راجع`, `اتأكد`, `كلم`, `تابع`) |
| Delays | `after 2 days`, `in 24 hours`, `after a week`, `بعد يومين`, `بعد 3 أيام`, `خلال ساعة` |
| Numbers | `5000`, `5,000`, `12k`, `٥٠٠٠`, number words in both languages |

Arabic is normalised before matching (hamza forms, taa marbuta, alef maqsura, diacritics, Arabic-Indic digits), and attached prefixes are peeled: `وبعد` is `و` + `بعد`, `بالفاتورة` is `ب` + `ال` + `فاتورة`.

What it does not do: free-form reasoning, synonyms outside the lexicon, nested branches ("if X otherwise Y"), or more than one action of the same type per clause. Those show up in the unparsed list rather than being invented.

## How the preview decides

Steps run in order. A **condition** guards everything after it: if it does not hold, the flow stops there and the remaining steps are reported as not reached. A missing field is reported as *unknown*, never as a pass. **Approvals** put the flow on hold, **notifications** and **tasks** are actions, and **delays** advance a virtual clock so each row shows the time it would happen.

This is a preview of the saved definition: nothing is stored, sent or executed.

## Data model

| Table | Holds |
|---|---|
| `workflows` | Owner, name, trigger, the original request text, language, which drafter produced it, status (`draft`, `active`, `archived`), overall confidence, the assumptions the drafter made |
| `workflow_steps` | Ordered steps: type, title, typed config (JSON), confidence, `needs_review`, the reason, and the exact words it came from |
| `workflow_unparsed_spans` | Phrases the parser could not place, with the reason and whether the user has handled them |

`workflows.user_id` scopes everything. A `WorkflowPolicy` lets owners work on their own workflows; an admin can read any workflow but cannot change someone else's definition.

## Tests

```bash
php artisan test
```

```
Tests:    78 passed (281 assertions)
```

What they cover: an English request producing the expected ordered steps and approver; an Arabic request producing its steps; an amount threshold extracted as a numeric condition; an unrecognised clause appearing in `unparsed` with its exact text; editing a draft and saving the edit; a saved workflow appearing in the list and its view showing the steps in order; the preview matching above the threshold and not below; reordering persisting; the HTTP drafter asserted against a faked client; plus thresholds with separators, `k` suffixes and Arabic-Indic digits, low-confidence flagging, delay reading in both languages, mixed-language requests, the condition evaluator's operators and unknowns, policy checks, validation, the login throttle and themed 404 pages.

The parser and the previewer are plain classes with no HTTP or database dependency, so their tests run without either.

## Run it

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Demo accounts: `demo@workflow.test` / `password` (has the seeded workflows) and `admin@workflow.test` / `password` (admin role).

The compiled stylesheet is committed under `public/build`, so the demo runs without `npm`. To change styles: `npm install && npm run build`.

The demo seeds its workflows by running the real drafter over the example sentences, so what you see is what the parser actually produces.

## Notes

- sqlite for the demo; migrations use portable column types and no sqlite-only SQL, so `DB_CONNECTION=mysql` works with the same schema.
- No money, no external service and no credentials are needed to run it.
- The interface is English while drafted content keeps the language of the request; step titles and quoted source text are in the language the user wrote.
