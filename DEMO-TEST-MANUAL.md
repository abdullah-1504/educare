# Black Opportunity Learning Hub: Demo and Test Manual

**For the local demonstration | Course:** `EDUCARE-DEMO`  
**Course URL:** http://localhost:8085/course/view.php?id=2  
**Suggested demo length:** 15 minutes

## 1. Be clear about what this demo proves

This is a local Moodle prototype using synthetic accounts and data. It demonstrates the course structure and configured Moodle features; it is not a production deployment or an accessibility certification.

The program is one bilingual course of eight modules. Every module has the same six steps: Start here, Watch the session, Resources, Practice, Check your learning and Reflect. There are 13 session pages: one 90-minute session in each of modules 1–7, and six 45-minute segments in Public speaking (module 8). The provider has not supplied the actual recordings or companion files. Each session page says these assets are pending, except module 2's, which holds a short captioned **test sample**.

Do not describe the recording requirement as complete. The cohort report is live, but its figures come from five synthetic learners; do not claim that unperformed accessibility and device tests have passed.

## 2. Start and prepare the local demo

1. On a computer that has never run the demo, follow the setup in `README.md` (one command: `./setup.sh`). If Moodle is already running, open the course URL above. If it is set up but stopped, run this from the repository folder:

   ```sh
   source ./env.sh
   mdc start
   ```

2. Wait for Moodle to load at `http://localhost:8085`.
3. Use a demo username and the shared demo password chosen when `./setup.sh` was run. The password is the same for all demo accounts; do not put it in slides or distribute it beyond the demo team.
4. Open a separate private/incognito browser window for each role you test. Log out between accounts; otherwise a previous account’s session can make a permissions check misleading.
5. Set browser zoom to 100% for the walkthrough. Keep the French language option available.
6. Use only the synthetic accounts and data. Do not enter real learner or accommodation information.

## 3. Suggested 15-minute presenter walkthrough

### 0:00–2:00 — Welcome and language

- Log in as `demo_learner`. Show the login page: one card, the language switch above it, and the help panel below.
- On **Home** (the Program home), walk down the page:
  - **Your next step**: "Step 2: Watch the session" in module 2, with **Continue where you left off**;
  - **Your learning at a glance**: modules completed, steps done, recordings watched and certificates. These are real Moodle completion figures, and only the learner and the program team can see them;
  - **Coming up**: the next live session from the course calendar, and "Your pace" with **Ask privately for more time**;
  - **Your modules**: a card per module with its status, steps done and one action. Modules 3–6 show "Not open yet" with their opening date; module 7 is not shown, because it is unpublished;
  - the **Holistic wellness seminars**, never tracked;
  - **Help**: the how-to guide and **Message the coordinator**.
- Type a short message to the coordinator and send it. It goes privately to `demo_admin_2` as a Moodle message: log in as `demo_admin_2` later to show it arrived.
- Open **My modules**. It opens the learner's current module (module 2), with the six steps at the top and every module on the right. Each module has the same six steps.
- Use **FR** in the top bar to switch to Canadian French and back. You stay on the same page; the interface, module names and page text all change language, and the progress ring does not change. Only one language shows at a time.
- Open **Accessibility** from the button next to FR at the top of the page (or **Display settings** in the user menu, or Alt+A). The settings open on the right, over the dimmed page. Raise the text size, choose the OpenDyslexic Alta font and a colour scheme: the whole page changes at once, and the choice is saved to the account. Press **Reset to default** to return to the standard look. The same button is on the sign-in page, where the choice is kept in the browser.

**Say:** “The interface language and course materials support English and Canadian French. This local language-switch scenario has been checked; a full accessibility audit has not.”

### 2:00–5:00 — The six steps and module structure

- Select **My modules** in the top bar. Module 2's **module page** opens:
  - at the top, "Module 2 of 8" above the name, its capability and level;
  - below it, the six steps as a row of cards: Start here **Done**, Watch the session **You are here**, the others **Not started**. Each step links to its card;
  - a card per step with its activities. The session page has **Mark as done**, the Resources show the file type and size, and Practice, Check and Reflect show what to do and how long it takes;
  - **Back to home** and **Next step**;
  - on the right: every module with its status, **Your progress** ("1 of 6 steps done"), the next live session, and **Stuck?**, the same private message to the coordinator as on Home.
- Open any activity in the module, for example the session recording (Home's **Continue** on module 2 opens it too). The same steps stay at the top, with that activity's step marked **You are here**, and the modules stay on the right. A step card opens the module page at that step. During a quiz attempt, the quiz panel comes first on the right.
- Narrow the window to phone width and switch to **FR**. The steps at the top wrap into two columns. Below them, the module page starts with the current step ("Vous êtes ici"), then the step cards, then the modules and help.
- Open module 1 from the list on the right. Demo Learner 1 has completed all six steps; the page offers **Next module**.
- In module 1 Start here, point out the short French passage: it stays in French in both languages and is marked so screen readers read it in French.
- Show modules 3–6 with their opening dates: opening one from the list on the right keeps the same layout, with every step "Not open yet" and the date it opens. Then show the Public speaking segments, where only session 1 is open.
- Show the tags on module 2: the chips under its title read **Capability: Planning** and **Level: Foundations** (in French, *Capacité : Planification*, *Niveau : Fondements*). Select a chip: **Explore by topic** opens, filtered to that tag, with every planning activity in the program by module and step. Change the filters and select **Apply filters**; locked modules show when they open.
- Open the wellness seminars. They are never tracked: they have no completion mark and do not count toward progress.
- Module 7 is not visible to learners: it is unpublished. Show it later as the reviewer.

### 5:00–7:00 — Session pages and media status

- Open a module's Watch the session page. Show its bilingual learning brief, planned duration, and pending-resource notice.
- Explain that all 13 session pages are structured, but the actual external-provider recordings, captions, and transcripts are not available.
- Module 2's session page holds a **test sample** with English and French caption tracks. It is restricted to the learners' organizations (each a Moodle group). Do not count it as one of the 13 required recordings. Demonstrate caption-track selection only if the sample player loads correctly.

**Say:** “The course is ready to host the media. We still need the 13 provider recordings and their English/French caption and transcript files. We will not count sample clips as delivered sessions.”

### 7:00–9:00 — Assessment and accommodation

- Every module's **Check your learning** has five questions, one per page. Their text is a placeholder until the curriculum developer writes them.
- As Demo Learner 4 (`demo_org_4`), open module 2's check:
  - show the line above the question (module · 5 questions · answers save automatically) and the answers as full-width rows;
  - choose an answer, then **Check**: the feedback appears at once, and the panel shows a tick on question 1 and "1 of 5 answered";
  - **Your time** says "No time limit";
  - choose an answer on question 2, then **Save and leave**: the quiz page opens, and **Continue your attempt** shows the saved answer.
- Module 1's check is the timed one. On its quiz page and in **Your time**, Demo Learner 4 sees 10 minutes and Demo Learner 1 (`demo_learner`) sees 15. Neither sees why.
- As an administrator, show the extra-time override on that quiz. Only administrators can see it. Avoid displaying or inventing a disability or medical reason.
- After the demo, delete the attempts you started (quiz **Results**, as an administrator), so the demo learners' progress stays as built. The demo accounts and quiz data are synthetic.
- Show **Reflect**: a private written reflection. Facilitators and coaches cannot read it; administrators can.
- The **certificate** (Program home) opens once all eight checks are complete. No demo learner has earned it: modules 3–6 open in 2027 and module 7 is unpublished.
  - As a learner, open its **web page version** (in the course's **Program home** section, the link under **Certificate of completion**): it lists each module's check, done or not.
  - As an administrator, open the web page version: a preview with a sample name, **Print** (the certificate alone) and **Edit and preview the PDF**.
  - An earned certificate shows the learner's name, date of completion and verification code, in the page's language, with a link to verify it. The PDF follows the learner's profile language. The PDF's own accessibility has not been validated; the web page version is the accessible one.

### 9:00–12:00 — Role boundaries and privacy

Use separate private windows and one account at a time. Each account's dashboard names its role and shows that role's tasks. The course header shows "Your access": what the account's permissions allow and what they don't. `scripts/apply-roles.php` sets these permissions from the client's account and roles tables. `scripts/check-roles.php` checks every cell of the roles table against each role's real access; run it before the demo (see section 4).

- **Learner — `demo_learner`:** sees their own progress and "Continue learning", and the module 2 recording (their organization). Their **Grades** page lists the checks of the open modules, one category per module (empty until they take a check). Should not see module 7, the cohort progress report, the Participants page or anyone else's records.
- **Facilitator — `demo_facilitator`:** "Your role · Facilitator": open the course, **Cohort progress report**, Participants, post an announcement, schedule a session; can add and edit content. In editing mode, show that a session recording offers no Edit settings or Delete: only the content developer and administrators upload recordings. Verify that grades, logs, quiz reports and accommodations are not available.
- **Content developer — `demo_content`:** "Your role · Content developer": course settings, question banks, content bank; can build quizzes, SCORM and H5P, and edit the session recordings. Verify that the cohort progress report, Participants, grades and learner records are not available.
- **Coach — `demo_coach`:** "Your role · Coach": course content, the module 2 recording and the **Cohort progress report** (group totals, no names). Verify that module 7, Participants and learner records are not available.
- **Reviewer — `demo_reviewer`:** "Your role · Advisory Council reviewer": module 7, which is unpublished, to review before release. Verify that the recording, the cohort progress report and learner records are not available.
- **Accessibility specialist — `demo_accessibility`:** "Your role · Accessibility specialist": every item including the restricted recording, quiz preview. Verify that the cohort progress report, learner records and accommodations are not available.
- **Administrator — `demo_admin` or `demo_admin_2`:** "Your role · Administrator": accounts, reports, the cohort progress report, course management, the accommodation (extra time for Demo Learner 1). The only accounts besides the learner that see individual activity.

If an account sees information outside its intended role, stop the demo of that scenario and record the result for correction. Do not infer privacy compliance from the role names alone.

### 12:00–15:00 — Cohort report and close

- As `demo_coach` (or a facilitator or administrator), open **Cohort progress report** from the dashboard. Point out the note: group totals only, no learner names, wellness seminars excluded.
- The four figures: 5 organizations enrolled, modules completed "Fewer than 3 of 40", average module progress and recordings watched. Then the table: each module's organizations started and completed, and average progress. Modules 3–7 read "Not open yet".
- Explain **"Fewer than 3"**: any figure based on one or two organizations or learners is hidden, so a small group can't be singled out (an administrator can change the threshold in the theme settings).
- Filter by **Capability tag: Planning** and select **Apply filters**: only module 2 remains, and the figures above follow. Select **Export CSV** and open the file: the same rows, the same "Fewer than 3", no names.
- The figures are live: they follow the same rules as each learner's own progress.
- Summarize what is configured and what remains dependent on provider files or further testing.

**Suggested closing:** “This local prototype demonstrates the planned bilingual course, role-based scenarios, assessments, and session structure. Provider media and several accessibility, reporting, and deployment checks remain outstanding before this can be represented as a complete production solution.”

## 4. Accessibility and RFP test checklist

Record each result as **Pass**, **Fail**, or **Not tested**. Include the browser/device, account, date, and a short note. Do not mark an item as passed based only on the theme colors.

### Keyboard, zoom, and display

- [ ] Use only Tab and Shift+Tab to reach links, menus, activities, and controls; use Enter/Space to activate them.
- [ ] Confirm the skip-to-content link and visible keyboard focus.
- [ ] Test at 200% zoom and then 400%. Check that content reflows and controls remain usable. Note the known wide-gradebook-table reflow exception.
- [ ] Test the operating system’s reduced-motion preference and note any distracting drawer animation.
- [ ] On Windows, test a forced-colors/high-contrast mode. Record any text or controls that disappear or become hard to distinguish.
- [ ] In a check, Tab from the first answer before choosing one: focus moves to **Check**, then **Next question**. Arrow keys choose an answer.

### Assistive technology and language

- [ ] Retest the deployed Moodle version with NVDA and/or JAWS on Windows.
- [ ] Test the website (not just the Moodle app) with VoiceOver on iPhone and TalkBack on Android.
- [ ] Switch English/Canadian French while viewing course content. Confirm the page remains usable and progress indicators remain available.
- [ ] Check that English and French passages are announced in the correct language by the screen reader.
- [ ] In **Accessibility**, try each feature (text size, font, line height, letter and word spacing, colours, links, images, motion) on the Home page, a module page and a check, then **Reset to default**: every page returns to the standard look, including after a reload.
- [ ] Open and use **Accessibility** with the keyboard only (Enter on the button opens it, Escape closes it and returns to the button) and with a screen reader, on the sign-in page and once signed in.

### Content, reports, and privacy

- [ ] In the page editor, run the available accessibility checker for headings, alt text, contrast, and table captions.
- [ ] Confirm whether the Brickfield whole-course checker is installed and run it before claiming whole-course checking.
- [ ] Open the cohort progress report as each of the three roles, filter it, and export the CSV: same figures, no names, "Fewer than 3" where a group is small.
- [ ] Run `scripts/check-report.php` (see `README.md`). It must end with "The cohort report counts as expected and names no one."
- [ ] Run `scripts/check-roles.php` (see `README.md`). It must end with "Every role matches the client's roles table."
- [ ] Repeat the role-boundary checks above in the browser, especially reviewer and coach access to individual learner records, recordings and the cohort progress report.
- [ ] Test the certificate's web page version with a screen reader and the keyboard, and print it.
- [ ] Check the certificate PDF with accessibility tools before describing the PDF itself as accessible.

### Media and hosting

- [ ] When provider files arrive, verify each recording plays and has the correct English and French WebVTT tracks.
- [ ] Convert provider SRT captions to WebVTT before upload.
- [ ] Verify English and French transcripts are available with each recording.
- [ ] Host provider-supplied sign-language interpretation or audio-described versions where required.
- [ ] Keep a checklist for all seven 90-minute organizational sessions and six 45-minute public-speaking segments. Until their files are received and tested, keep the media requirement marked **Pending**.

## 5. RFP status to communicate accurately

**Configured for this local demo:** one bilingual program course that shows one language at a time; eight modules with the same six steps; 13 bilingual session briefs with the planned durations; capability and tier tags on every item, in both languages, with Explore by topic to filter by them; opening dates and live-session calendar entries; an unpublished module for reviewer preview; a five-question check per module with immediate feedback, Save and leave, and the person's own time; the timed quiz with an administrator-only extra-time accommodation; private reflections; seven role accounts whose access matches the client's roles table (checked by `scripts/check-roles.php`); five synthetic organizations as Moodle groups, with sample media restricted to them; wellness seminars excluded from tracking; a certificate that opens when all eight checks are complete, in the learner's language, with a verification code and an accessible web page version; and a live cohort progress report by module and tag, with filters, a CSV export, no names and small groups hidden.

**Still pending or not fully verified:** the 13 actual provider recordings and companion files; real quiz questions for every module (placeholders now) and the module documents (generated placeholders now); full screen-reader, mobile, 200%/400% zoom, reduced-motion, and forced-colors testing; validation of the certificate PDF's accessibility (the web page version is provided); and production hosting, Canadian data residency, backups, and encryption evidence. The local demo does not prove these production requirements.

## 6. After the demo

- Record failed and untested checks with an owner and follow-up date.
- Request the missing provider files and confirm delivery format and language tracks.
- Rotate the shared demo password before any wider distribution.
- Keep synthetic data in the local demo; do not import real learner records until privacy, hosting, access, and retention controls are approved.
