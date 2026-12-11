# Student Portfolio & Career Development System

A Laravel web app where students build a portfolio, track skills, see skill gaps and get **explainable, rule-based career matches**, with a **Resume Builder** and **optional AI** features (career drafting, portfolio feedback, resume review, job-search ideas and a learning advisor) that keep a human in control.

Personal project. All names and records shown are fictional.

![Student dashboard](docs/screenshots/student-dashboard.png)

## Highlights
- **Transparent matching:** every score shows why, which skills are met or missing, and which projects demonstrate them ([rules](docs/MATCHING.md)). AI never ranks students.
- **AI career drafting (Admin):** AI drafts a career, its skill requirements, career field, interests and related courses, starting from a title or from a course; nothing is saved until the Admin reviews and approves it, and new careers stay hidden until published.
- **AI portfolio feedback (Student):** the student sees the exact text to be sent and must consent first.
- **Resume Builder and AI resume review:** build a resume from your own saved records (no AI), then optionally get AI suggestions on a saved, uploaded (.docx, .txt, .pdf) or pasted resume. The AI only suggests; it never edits the resume or invents qualifications.
- **Find Job Opportunities and Learning Advisor (Student):** for a chosen career, AI suggests job titles, search words and what to learn (tools, skills, practice projects). These are ideas, not vacancies; buttons open the job or learning site's own search. The AI never changes skills or match scores.
- **Privacy and access control:** Admin and Student roles, per-item public visibility, private file uploads, audit log.

## Screenshots
| Career matches | Admin dashboard |
|---|---|
| ![Career matches](docs/screenshots/career-matches.png) | ![Admin dashboard](docs/screenshots/admin-dashboard.png) |

| AI career suggestion review | AI portfolio feedback |
|---|---|
| ![AI suggestion review](docs/screenshots/ai-career-suggestion.png) | ![AI portfolio feedback](docs/screenshots/ai-feedback.png) |

| Resume Builder | AI resume review |
|---|---|
| ![Resume Builder](docs/screenshots/resume-builder.png) | ![AI resume review](docs/screenshots/ai-resume-review.png) |

| Find Job Opportunities | Learning Advisor |
|---|---|
| ![Find Job Opportunities](docs/screenshots/job-finder.png) | ![Learning Advisor](docs/screenshots/learning-advisor.png) |

| Career ideas from a course | Review: career field, interests, courses |
|---|---|
| ![Career ideas from a course](docs/screenshots/course-career-ideas.png) | ![Review with career field and interests](docs/screenshots/career-review-field.png) |

| Dark mode | Phone layout |
|---|---|
| ![Dark mode](docs/screenshots/dark-mode.png) | <img src="docs/screenshots/mobile.png" alt="Phone layout" width="260"> |

The AI screenshots use sample responses for illustration.

## Features
**Student**
- Dashboard with charts, completion checklist and career readiness
- Profile, educational background, skills, projects with skill evidence, achievements and certificates
- Work experience and a Resume Builder (three templates, preview, PDF download)
- Public portfolio with per-section and per-item visibility, plus preview
- Career catalogue, matches, skill gaps, Calibrate Suggestions, goals, development activities
- PDF portfolio and career reports
- Career catalogue shows each career's courses, career field and interests
- Optional AI portfolio feedback, AI resume review, Find Job Opportunities and Learning Advisor (add a suggestion to your own development activities)

**Admin**
- Dashboard, student accounts (create, search, activate/deactivate, one-time password links, CSV export)
- Career, skill and option catalogue; matching rules; optional self-registration; audit log
- Optional AI-drafted career suggestions, from a career title or from a course (courses are information only and do not affect matching)

**Interface:** responsive side menu, Light (Nude and Mist Blue) / Dark (Desert Sun and Dark Blue) / device theme, account settings page.

## Tech stack
PHP 8.3+, Laravel 13, MySQL/MariaDB (or SQLite), Blade, Bootstrap 5, vanilla JavaScript, Chart.js, DomPDF, an external AI API (optional), optional `smalot/pdfparser` for PDF resume upload, PHPUnit.

Node.js is not needed: Bootstrap and Chart.js are included in `public/vendor`.

## Installation
Requirements: PHP 8.3+ with `pdo_mysql` (or `pdo_sqlite`) and `zip`, and Composer. The steps below use Windows with XAMPP.

1. Clone or download the project, then open a terminal in its folder.
2. Start MySQL in XAMPP and create an empty database, e.g. `student_portfolio` (utf8mb4_unicode_ci).
3. Install and configure:
   ```powershell
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   notepad .env
   ```
4. In `.env`, set the database and a password for the demo accounts:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=student_portfolio
   DB_USERNAME=root
   DB_PASSWORD=
   DEMO_PASSWORD=
   ```
   Type your own password (8+ characters) after `DEMO_PASSWORD=`. If blank, a random one is printed once. A blank database root password is acceptable only on a local machine.
5. Create the tables and demo data, then run (if you are updating an older copy, run `php artisan migrate` and `php artisan db:seed --class=CatalogueSeeder` instead):
   ```powershell
   php artisan migrate --seed
   php artisan serve
   ```
6. Open http://127.0.0.1:8000.

## Demo accounts (fictional, local only)
| Email | Purpose |
|---|---|
| admin@example.com | Admin |
| alex@example.com | Complete profile, web development |
| bea@example.com | Complete profile, design |
| carlo@example.com | Complete profile, data |
| mika@example.com | Complete profile, nursing |
| nico@example.com | Complete profile, civil engineering |
| pia@example.com | Complete profile, hotel and restaurant management |
| dana@example.com | Empty profile |
| eli@example.com | Deactivated |
| fae@example.com | Pending approval |

All use your `DEMO_PASSWORD`. The demo seeder refuses to run when `APP_ENV=production`.

## AI features (optional)
Without a key, all AI features are hidden and everything else works.

1. Create your own key at https://aistudio.google.com/apikey.
2. Put it in `.env` only, in the AI key line at the end of the file (copied from `.env.example`).
3. Optional: `GEMINI_MODEL` (the model name) and `GEMINI_TIMEOUT` (seconds to wait, 10 to 180) are in the same file. If Google is briefly overloaded (HTTP 503), the app retries twice before showing a message.
4. Run `php artisan config:clear` and restart the server.

| Feature | What is sent to the AI provider (Google) | Safeguards |
|---|---|---|
| Career suggestion (Admin) | Career title or course name, and skill, career field, interest and career names from the catalogue | Admin edits and approves; new careers, skills, career fields and interests are created only if ticked; new careers stay hidden until published; courses do not affect matching |
| Resume review (Student) | Resume text (saved resume without name, email, phone, location, links and school, or an uploaded or pasted resume with those parts masked) and, optionally, the title, description and required skills of a catalogue career | Exact text shown first; consent required; the AI never edits the resume; best-effort masking; the student checks the text before sending; 10 requests per 10 minutes; result kept only in the session |
| Portfolio feedback (Student) | Headline, about-me, program, skills, project text, achievement titles | Preview and consent; account name, email, school, dates, links and files left out; best-effort masking; 5 requests per 10 minutes; changes nothing |

| Find Job Opportunities (Student) | The chosen career (title, description, match band), the student's program, year level, skills, project and work experience text (no organisation names), up to 8 achievement titles | Exact text shown first; consent required; titles are search ideas, not vacancies; the place is only used in the search link; 5 requests per 10 minutes; result kept only in the session; changes nothing |
| Learning Advisor (Student) | Same kind of text as above, plus the skills missing for the chosen career | Same safeguards; the student chooses what to add to their own activities; skills and match scores never change |

Requests ask the AI service not to store the interaction (`store: false`), AI answers are validated and escaped before display, and the audit log records that a request happened, not its content.

**Use fictional data only.** On the free tier Google may use submitted content to improve its products and human reviewers may read it, the API is for users 18 or older, and usage limits apply. See the [AI API terms](https://ai.google.dev/gemini-api/terms).

### Resume files (optional PDF support)
The AI Resume Review accepts `.docx` and `.txt` files out of the box. Reading `.pdf` files needs one extra package (not installed by default):
```powershell
composer require smalot/pdfparser
```
Files are only read to extract text; they are not stored. Scanned or image-only PDFs cannot be read. Without the package, the page shows a clear message and the other options keep working.

## Admin commands
- Setup without demo data: `php artisan migrate`, `php artisan db:seed --class=CatalogueSeeder`, `php artisan app:create-admin`
- Reset a local password: `php artisan app:reset-password admin@example.com`
- Start over (**deletes all data**): `php artisan migrate:fresh --seed`

## Tests
```powershell
php artisan test
```
Uses in-memory SQLite (needs `pdo_sqlite`) and a faked AI API. Do not run after `php artisan config:cache`. Details in [TESTING.md](TESTING.md).

## Limitations
- Built for local use and demonstration; it has not been hardened or tested for production hosting.
- No mail server: the Admin hands the student a one-time password link.
- No CSV import.
- AI output can be wrong and depends on Google's availability and limits.

## Future Enhancements
**Planned only. None of the items below is implemented in the current version.**

| Planned enhancement | What it would add | What exists today |
|---|---|---|
| Gmail integration | Automated email notifications | No email is sent; the Admin hands over password links |
| Resume analysis against job listings | Compare a resume with a specific job posting | AI resume review against a catalogue career; no job listings |
| Job finder using a real job-listing source | Show real openings inside the app through a legitimate listing provider and match them to student skills. Vacancies would come from the provider, never generated by AI | AI search ideas and buttons that open JobStreet, Indeed, LinkedIn or Jooble search pages; no job listings are fetched or stored |
| AI interview preparation | Practice questions and feedback | Not available |
| Career progress tracking (expanded) | History and trends of readiness over time | Goals, development activities and current skill readiness |
| External learning platform integration | Courses and learning progress from outside platforms | AI learning ideas with search buttons for YouTube, Google, Coursera and Udemy; no course data or progress is imported |

## Notes
- Uploads are stored in `storage/app/private` and downloadable only by their owner.
- The root `.htaccess` stops Apache from serving the project folder. Use `php artisan serve`.
- Audit log times are UTC. Sample CSV export: `docs/samples/`.

## Troubleshooting
| Problem | Fix |
|---|---|
| `php` or `composer` not recognized | Add to Path, open a new terminal |
| Composer zip error | Enable `extension=zip` in php.ini |
| `could not find driver` | Enable `pdo_mysql` / `pdo_sqlite` in php.ini |
| Connection refused / access denied | Start MySQL and check `.env` |
| No application encryption key | `php artisan key:generate` |
| `.env` change ignored | `php artisan config:clear`, restart server |
| No AI buttons | Add the AI key to `.env`, clear config, restart |
| AI says it is unavailable or times out | Google may be busy; wait and retry. You can raise `GEMINI_TIMEOUT` or try another `GEMINI_MODEL` in `.env`, then `php artisan config:clear` |
| Table `career_course` does not exist | Run `php artisan migrate` |
| AI cannot connect (`cURL error 60` in the log) | Set `curl.cainfo` in php.ini to a CA bundle; do not disable certificate checks |

## Third-party
Laravel, DomPDF (laravel-dompdf), Bootstrap and Chart.js are used under their own licenses.
