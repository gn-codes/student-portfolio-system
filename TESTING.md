# Testing

## Automated tests
```
php artisan test
```
103 tests, 821 assertions, all passing on 2026-12-11 (Linux, PHP 8.3.6, in-memory SQLite). The AI API is always faked in tests, so they need no key and make no external requests.

## Browser checks (developer)
Chromium at 1366px and 375px against SQLite: linked pages as Student and Admin, project create/delete, calibration, one-time link, password change, deactivation, menu, drawer and themes. The AI screens (including Job Finder, Learning Advisor and course drafting), the Resume Builder and the resume upload were checked with a local stand-in for the AI service. The Light and Dark colour themes and the phone layout (390px, no sideways scrolling) were checked on 2026-12-11.

## Manual checks by the project owner (Windows 11, XAMPP, MariaDB)
- Installation, migrations and demo data.
- Admin and Student dashboards; creating a student and setting the password with a one-time link.
- A Student opening `/admin` gets 403; a deactivated account can no longer log in.
- AI career suggestion with the real AI API: draft, partial approval, publish, visible to a student.
- Resume Builder: saving, preview and PDF download (the Download PDF button appears only after saving).
- AI Portfolio Feedback with the real AI API (fictional demo data), on 2026-12-07.
- AI Resume Review with the real AI API, using the saved resume and a PDF made by the Resume Builder (PDF reading needed `smalot/pdfparser`), on 2026-12-07. Fictional data only.
- Find Job Opportunities with the real AI API for a technology career and for an education career (High School Teacher), and the **Search** button on JobStreet, Indeed, LinkedIn and Jooble (each opened its own search page), December 2026.
- Learning Advisor with the real AI API for a technology career, a civil engineering course idea and an education career; **Add to my activities** (Planned activities created); **Search to learn** on YouTube, Google, Coursera and Udemy, December 2026.
- Admin AI career drafting from a course with the real AI API: course (BS Civil Engineering, BS Education) to career ideas, a custom career, review, publish, and the courses shown to a student; AI-suggested Career field (called Work area before v21) and Interests on the review page (Education preselected, three interests), on 2026-12-10. Fictional data only.

## Not tested
Apache hosting, production deployment, the Job Finder and Learning Advisor on any job or learning site not listed above, browsers other than Chromium-based ones, real phones, reading a Word (.docx) resume made by Word itself, and PDF files from other tools or scanned PDFs. Laravel skips CSRF checks in automated tests.

## Scenarios
"Passed" means the developer's automated or browser run. "Not automated" means the scenario is a manual check that has no recorded result.

## Authentication and authorization

| ID | Scenario | Expected result | Result |
|---|---|---|---|
| T01 | Log in and log out as Admin and Student | Correct dashboard; logout returns to login | Passed |
| T02 | Log in with deactivated (eli) or pending (fae) account | Rejected | Passed |
| T03 | Wrong password 6 times | Blocked for about one minute (429) | Passed |
| T04 | Guest opens /admin | Redirected to login | Passed |
| T05 | Student types /admin, /admin/students, export URL | 403 Forbidden | Passed |
| T06 | Admin types /student or a student report URL | 403 Forbidden | Passed |
| T07 | Deactivate a logged-in student | Next click returns to login | Passed |
| T08 | Bea opens Alex record or file URL by ID | 404 Not Found | Passed |

## Accounts and CRUD

| ID | Scenario | Expected result | Result |
|---|---|---|---|
| T09 | Admin creates a student | Account saved, one-time link shown, logged | Passed |
| T10 | Student uses the link, then reuses it | Password set once; reuse rejected | Passed |
| T11 | Edit, search, filter, activate, deactivate, reset link | Works and appears in audit log | Passed |
| T12 | Export CSV | Students only, no passwords, formula text neutralised | Passed |
| T13 | Enable self-registration, register, approve | Pending until approved; never Admin | Passed |
| T14 | Create, edit, delete: education, skills, projects, achievements, goals, activities | Saved to database and shown | Passed |
| T15 | Admin manages skills, options, careers, requirements | Saved; items in use cannot be deleted | Passed |
| T16 | Upload PDF then delete record | File stored privately, then removed | Passed |
| T17 | Delete button, Cancel on confirm dialog | Record stays | Not automated |
| T18 | Change own password | New password works | Passed |

## Career recommendations

| ID | Scenario | Expected result | Result |
|---|---|---|---|
| T19 | Alex, Bea, Carlo open Matches | Top: Web Developer, UI/UX Designer, Data Analyst | Passed |
| T20 | Alex vs Web Developer | Skills 94%, score 97%, Strong, Git needs improvement | Passed |
| T21 | Dana opens Matches | Guidance on missing information, no scores | Passed |
| T22 | Add a match as goal; open Goals | Goal listed with skill readiness | Not automated |
| T23 | Admin changes a career requirement | Student scores follow the change | Not automated |

## Calibrate Suggestions

| ID | Scenario | Expected result | Result |
|---|---|---|---|
| T24 | Alex selects Design only, career field priority 5, others 0 | UI/UX Designer becomes 100% | Passed |
| T25 | All priorities 0 | Validation error | Passed |
| T26 | Out-of-range priority or wrong option ID | Rejected | Passed |
| T27 | Move sliders | Number beside slider updates | Passed (browser) |

## PDF export

| ID | Scenario | Expected result | Result |
|---|---|---|---|
| T28 | Download portfolio and career PDF (alex, dana) | Valid PDF downloads | Passed |
| T29 | Open PDF and read it | Content matches own records, readable | Alex's PDFs checked by eye |
| T30 | Report URL while logged out | Redirected to login | Passed |

## Validation and security

| ID | Scenario | Expected result | Result |
|---|---|---|---|
| T31 | Empty required fields, end date before start, level 9 | Errors shown, nothing saved | Passed |
| T32 | Project link javascript:alert(1) | Rejected | Passed |
| T33 | Upload .php or file over 2 MB | Rejected | Passed |
| T34 | Send role=admin or user_id in a request | Ignored | Passed |
| T35 | Public portfolio on, then private; inactive owner | Visible without email/files, then 404 | Passed |
| T36 | Submit a form with an expired or missing CSRF token | 419 Page Expired | Not automated |
| T37 | Type &lt;script>alert(1)&lt;/script> as a project title | Shown as text, never runs | Not automated |
| T38 | Open http://localhost/<project-folder>/.env with Apache on | Forbidden | Not automated |

## Display

| ID | Scenario | Expected result | Result |
|---|---|---|---|
| T39 | Visit linked pages at 1366px and 375px | No errors or sideways page scroll | Passed (browser) |
| T40 | Dashboards compared with database records | Numbers and charts match | Screenshots checked by eye |

## Careers, progress and matching rules

| ID | Scenario | Expected result | Result |
|---|---|---|---|
| T41 | Dana opens Careers | Active careers with required/preferred skills; hidden careers absent | Passed |
| T42 | Alex completes an activity, then opens Dashboard | Activity progress and goal bars update | Passed |
| T43 | Admin changes skill weights and bands in System settings | Student scores or bands change; action logged | Passed |
| T44 | Preferred weight above required, or bands out of order | Validation error | Passed |
| T45 | Student sends matching-rule update | 403 Forbidden | Passed |

## Portfolio visibility, checklist, explanations and skill evidence

| ID | Scenario | Expected result | Result |
|---|---|---|---|
| T46 | Hide profile sections, a skill, an achievement and a project; open Preview and public link | Hidden content absent from both | Passed |
| T47 | Open the public link in a private window | Opens without login; no email or files | Passed |
| T48 | Edit a project and tick skills; open Matches and Preview | Skills listed with the project; score unchanged | Passed |
| T49 | Open Dashboard as dana and alex | Checklist with To do tips for dana; all Done for alex | Passed |
| T50 | Open Matches as alex | Summary of met, partial and missing skills and project evidence | Passed |

## Non-IT course

| ID | Scenario | Expected result | Result |
|---|---|---|---|
| T51 | Log in as mika; open Dashboard and Matches | Top match Staff Nurse, Strong; program BS Nursing | Passed |

## Engineering and hospitality

| ID | Scenario | Expected result | Result |
|---|---|---|---|
| T52 | Log in as nico and pia; open Matches | Top: Junior Civil Engineer and Front Office Associate, Strong | Passed |

## AI career suggestions (optional)
These need your own AI key to try live.

| ID | Scenario | Expected result | Result |
|---|---|---|---|
| T53 | With a real key, suggest "Accounting Associate" | Review page with description and skills; nothing saved yet | Passed manually with the live API (owner) |
| T54 | Edit the draft, untick a skill, save | Only approved items saved; new career hidden | Passed (faked) |
| T55 | Suggest on an existing career without ticking Replace | Description unchanged; ticked skills added | Passed (faked) |
| T56 | Remove the key | Button hidden; other pages work | Passed |
| T57 | Student or guest calls the AI URLs | 403 or login redirect | Passed |
| T58 | Service returns an error or limit | Plain message; nothing saved | Passed (faked) |

## Navigation and theme

| ID | Scenario | Expected result | Result |
|---|---|---|---|
| T59 | Click the menu button on desktop, then refresh | Menu collapses to icons and stays that way | Passed |
| T60 | On a phone-width window, open the menu | Drawer opens with all features | Passed |
| T61 | Settings: pick Light, Dark, Same as device; move between pages | Theme applies and is remembered in that browser | Passed |
| T62 | Settings: change password and log out | Both work from this page | Passed |

## AI Portfolio Feedback (optional)
Try T63 with your own key and fictional data only.

| ID | Scenario | Expected result | Result |
|---|---|---|---|
| T63 | As alex, open AI Feedback, tick consent, send | Feedback shown; portfolio unchanged | Passed manually with the live API (owner, 2026-12-07); consent, masking and rate limit passed with a faked response |
| T64 | Send without ticking consent, or with an empty portfolio (dana) | Nothing sent | Passed |
| T65 | Type an email, phone number and own name in the bio | Masked in the preview and in the request | Passed (faked) |
| T66 | Guest, Admin, or no API key | Not accessible; menu item hidden without key | Passed |
| T67 | Request more than 5 times in 10 minutes | Blocked (429) | Passed (faked) |

## Resume Builder
Menu → **Resume**. No AI is used.

| ID | Scenario | Expected result | Result |
|---|---|---|---|
| T68 | Open Resume as alex for the first time | Headline and summary suggested from profile; nothing saved yet | Passed |
| T69 | Save, view the preview, download the PDF | Own records only; PDF opens and is readable | Passed (PDF also read by eye); owner also saw the Download PDF button after saving |
| T70 | Untick a project and experience; leave email unticked | Left out of preview and PDF; email hidden | Passed |
| T71 | Try another student's record ID, javascript: link, bad template | Rejected | Passed |
| T72 | Type a script tag in the summary | Shown as text | Passed |
| T73 | Add, edit, delete Experience; another student opens its URL | Works for the owner; 404 for others | Passed |
| T74 | Open Resume as Admin or logged out | 403 or login | Passed |

## AI Resume Review (optional)
Try T75 with your own key and fictional data only.

| ID | Scenario | Expected result | Result |
|---|---|---|---|
| T75 | Save a resume, open AI Resume Review, tick consent, review with a career | Review and career fit shown; resume unchanged | Passed manually with the live API (owner, 2026-12-07) |
| T76 | Send without consent, with too little or too much pasted text, or with no saved resume | Nothing sent; message shown | Passed |
| T77 | Paste text with an email, phone number, link and your name | Replaced before sending | Passed (faked) |
| T78 | Saved resume review | Name, email, phone, location, links, school not sent | Passed (faked) |
| T79 | Guest, Admin, no API key | Not accessible; menu item hidden | Passed |
| T80 | Service error or limit; more than 10 requests in 10 minutes | Plain message; blocked (429) | Passed (faked) |
| T81 | Upload a .docx or .txt resume, then review | Text appears in the box with email, phone and name replaced; nothing sent until consent | Passed (faked); a real Word file was not tried |
| T82 | Upload a .php file, a file over 2 MB, a fake .docx, an image-only or too short file | Rejected with a message | Passed |
| T83 | Upload a PDF | Works only if `smalot/pdfparser` is installed; otherwise a clear message | Passed manually (owner, PDF made by the Resume Builder, 2026-12-07); other PDFs not tried |
| T84 | A resume line "Student Assistant" when the account name contains the word Student (as in the demo accounts) | Common words like Student and Assistant are not replaced; the name still is | Passed |

## Find Job Opportunities and Learning Advisor (optional)
The AI gives search ideas only. It does not return vacancies, and no job-listing service is used. Results are not saved and never change skills or match scores.

| ID | Scenario | Expected result | Result |
|---|---|---|---|
| T85 | As alex, Matches, Find Job Opportunities, tick consent, generate | Titles, related positions, keywords, level and work setup shown; a note says they are not vacancies | Passed manually with the live API (owner, December 2026) |
| T86 | Open the page without consent; as dana (little data); for a hidden career | Nothing sent; message or 404 | Passed |
| T87 | Check the "What will be sent" text | No name, email, school, organisation, dates or links; "Student Assistant" stays as written | Passed (faked) |
| T88 | Pick a title, a job site and a place, click Search | The site's own search page opens in a new tab with the title and place | Passed manually on JobStreet, Indeed, LinkedIn and Jooble (owner, December 2026) |
| T89 | Try a title that was not suggested, or another site name in the URL | No redirect to any other address | Passed |
| T90 | Generate for two different careers | Different suggestions; matches and scores unchanged | Passed (faked); live run for a technology and an education career (owner) |
| T91 | Learning Advisor: choose a career with a low match, tick consent, generate | Tools, skills and projects grouped as High priority, Recommended, Optional with reasons | Passed manually with the live API (owner, December 2026) |
| T92 | Click Add to my activities on a suggestion, twice | One Planned activity in your own list; skills and scores unchanged | Passed; also done manually (owner) |
| T93 | Another student or a guest tries to add a suggestion; no key set | Not possible; menu items hidden | Passed |
| T94 | Request more than 5 times in 10 minutes | Blocked (429) | Passed (faked) |
| T95 | In Learning Advisor, pick a site beside a suggestion and click Search to learn | The site's own search page opens in a new tab with the suggested name; nothing else is changed | Passed manually on YouTube, Google, Coursera and Udemy (owner, December 2026) |
| T96 | Use the AI while Google is briefly overloaded (HTTP 503) | The app retries up to two more times; a lasting overload gives a plain message; a rejected request (wrong key) is not retried | Passed (faked). A real 503 and slow responses were seen by the owner; they are reported with a plain message |

## Admin: AI career drafting from a course (optional)
Courses are information only. They are not used in matching, and every AI draft stays hidden until the Admin publishes it.

| ID | Scenario | Expected result | Result |
|---|---|---|---|
| T97 | Careers, Add new, pick or type a course, Suggest careers for this course | List of possible careers with reasons; careers already in the catalogue are flagged; nothing saved | Passed manually with the live API (owner, December 2026) |
| T98 | Pick one idea (or enter your own), Draft, review, tick courses, Save | Draft with description and skills; career saved as **Hidden**, linked only to the ticked courses | Passed manually with the live API (owner); faked in automated tests |
| T99 | Save a draft with no course ticked | Career applies to every course; a typed new course is not created | Passed |
| T100 | Type the name of an existing course in another capitalisation | The existing course is used; no duplicate | Passed |
| T101 | Link courses to many careers, then open Student Matches | Scores and bands are exactly the same as before | Passed |
| T102 | Options: add a course; edit a career and tick it; try to delete the course | Link saved; deletion blocked while in use | Passed |
| T103 | As a student, open Careers | Each career shows its courses or "Applies to every course"; hidden careers absent | Passed; also checked by the owner |
| T104 | As a student or guest, call the course URLs; no API key | 403, login redirect or 404; button hidden | Passed |
| T105 | In the course draft review, check Career field and Interests | Career field preselected (or a "New career field" tick box); interests ticked; at most 2 new ones; nothing saved yet | Passed manually with the live API (owner, 2026-12-10) |
| T106 | Untick a new career field or interest, save | The new name is not created | Passed |
| T107 | Save a draft for an existing career | Its career field is not changed | Passed |
| T108 | Options: look at the Career field and Interest lists after seeding | Education, Business and Finance, Public Service, Creative and Media and more interests are present | Passed |

## Colour themes and buttons
| ID | Scenario | Expected result | Result |
|---|---|---|---|
| T109 | Dark theme: look at the outline buttons (Find Job Opportunities, What to learn, Copy, Delete, Back, Export CSV) as student and Admin | Text and borders are easy to read; hover turns the button solid | Passed (Chromium) |
| T110 | Switch Light, Dark and System in Settings and look at the dashboard, side menu, buttons and charts | Light: Nude accent with Mist Blue side menu. Dark: Desert Sun accent with Dark Blue side menu. Text is readable; bar charts change colour | Passed (Chromium, 1366px and 390px) |
| T111 | Look for the label "Career field" in Admin (Careers list, Add/Edit form, AI review, Options) and as a student (Careers, Matches, Calibrate Suggestions) | The label "Career field" and a short hint are shown; no "Work area" text remains; match scores unchanged | Passed (checked in Chromium) |

## Known limitations
- AI suggestions need internet and your own key, can be wrong, and are subject to Google's limits.
- Job Finder and Learning Advisor give search ideas and open each site's own search page. They do not list real vacancies, and a site may change its search address later.
- No email: password links are handed over manually.
- No CSV import (not part of the brief).
- AI Resume Review masking is best effort: street addresses and ID numbers are not detected, so check the text before sending.
- PDF resume upload needs the optional package `smalot/pdfparser`; scanned PDFs cannot be read.
- No pagination on match results; intended for a small career catalogue.
