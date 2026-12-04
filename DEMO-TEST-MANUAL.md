# EduCare Moodle Demo and Test Manual

**For the local demonstration | Course:** `EDUCARE-DEMO`  
**Course URL:** http://localhost:8085/course/view.php?id=2  
**Suggested demo length:** 15 minutes

## 1. Be clear about what this demo proves

This is a local Moodle prototype using synthetic accounts and data. It demonstrates the course structure and configured Moodle features; it is not a production deployment or an accessibility certification.

The eight bilingual module sections and 13 session pages are in place: seven organizational sessions planned for about 90 minutes each, and six public-speaking segments planned for about 45 minutes each. The provider has not supplied the actual recordings or companion files. Each session page says these assets are pending.

Do not describe the recording requirement as complete. Do not describe the static cohort summary as a live Moodle Report Builder report, or claim that unperformed accessibility and device tests have passed.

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

- Start on the EduCare course page and introduce the course as a bilingual local prototype.
- Point out the personalised dashboard (greeting, real progress and "Continue learning"), the course header with progress, the welcome panel and course navigation. The EduCare theme is built on Moodle's audited Boost theme.
- Use Moodle’s language menu to switch English to Canadian French and back. Confirm you remain on the course and can still see the course progress indicators.

**Say:** “The interface language and course materials support English and Canadian French. This local language-switch scenario has been checked; a full accessibility audit has not.”

### 2:00–5:00 — Lessons and module structure

- Open Lesson 1 and Lesson 2. Show that lesson content includes English and French.
- Point out the communication capability and learning-tier tags on Lesson 2.
- Return to the course page and show the seven organizational modules, the public-speaking module, and the separate reviewer area.
- In the public-speaking module, point out its six 45-minute segment pages.

### 5:00–7:00 — Session pages and media status

- Open one session page. Show its bilingual learning brief, planned duration, and pending-resource notice.
- Explain that all 13 session pages are structured, but the actual external-provider recordings, captions, and transcripts are not available.
- If you show the sample media activity, call it a **test sample**, not one of the 13 required recordings. Demonstrate caption-track selection only if the sample player loads correctly.

**Say:** “The course is ready to host the media. We still need the 13 provider recordings and their English/French caption and transcript files. We will not count sample clips as delivered sessions.”

### 7:00–9:00 — Assessment and accommodation

- Open the quiz as `demo_learner` if time allows.
- Show the configured extra-time accommodation. Avoid displaying or inventing a disability or medical reason.
- Do not submit a real learner’s attempt. The demo accounts and quiz data are synthetic.
- Show the sample certificate only as a generated example; its PDF accessibility has not been validated.

### 9:00–12:00 — Role boundaries and privacy

Use separate private windows and one account at a time. Each account's dashboard names its role and shows that role's tasks. The course header shows "Your access": what the account's permissions allow and what they don't. `scripts/apply-roles.php` sets these permissions from the client's account table.

- **Learner — `demo_learner`:** sees their own progress and "Continue learning", and the captioned recording (their group). Should not see the reviewer preview, the Participants page or anyone else's records.
- **Facilitator — `demo_facilitator`:** "Your role · Facilitator": open the course, Participants, post an announcement, schedule a session; can add and edit content. Verify that grades, logs, quiz reports and accommodations are not available.
- **Content developer — `demo_content`:** "Your role · Content developer": course settings, question banks, content bank; can build quizzes, SCORM and H5P. Verify that Participants, grades and learner records are not available.
- **Coach — `demo_coach`:** "Your role · Coach": course content only. Verify that the recording, the reviewer preview, Participants and learner records are not available.
- **Reviewer — `demo_reviewer`:** "Your role · Advisory Council reviewer": the reviewer preview (an unpublished item). Verify that the recording and learner records are not available.
- **Accessibility specialist — `demo_accessibility`:** "Your role · Accessibility specialist": every item including the restricted recording, quiz preview. Verify that learner records and accommodations are not available.
- **Administrator — `demo_admin` or `demo_admin_2`:** "Your role · Administrator": accounts, cohort reports, course management, the accommodation (extra time for Demo Learner 1). The only accounts besides the learner that see individual activity.

If an account sees information outside its intended role, stop the demo of that scenario and record the result for correction. Do not infer privacy compliance from the role names alone.

### 12:00–15:00 — Cohort summary and close

- Show the cohort summary and CSV example. Explain that this is static synthetic data, not a live Moodle Report Builder export.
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

### Assistive technology and language

- [ ] Retest the deployed Moodle version with NVDA and/or JAWS on Windows.
- [ ] Test the website (not just the Moodle app) with VoiceOver on iPhone and TalkBack on Android.
- [ ] Switch English/Canadian French while viewing course content. Confirm the page remains usable and progress indicators remain available.
- [ ] Check that English and French passages are announced in the correct language by the screen reader.

### Content, reports, and privacy

- [ ] In the page editor, run the available accessibility checker for headings, alt text, contrast, and table captions.
- [ ] Confirm whether the Brickfield whole-course checker is installed and run it before claiming whole-course checking.
- [ ] Test a cohort CSV export with synthetic data. Label the current static summary accurately; do not call it a live Report Builder report.
- [ ] Repeat the role-boundary checks above, especially reviewer and coach access to individual learner records and recordings.
- [ ] Check the certificate PDF with accessibility tools and screen-reader/keyboard tests before describing it as accessible.

### Media and hosting

- [ ] When provider files arrive, verify each recording plays and has the correct English and French WebVTT tracks.
- [ ] Convert provider SRT captions to WebVTT before upload.
- [ ] Verify English and French transcripts are available with each recording.
- [ ] Host provider-supplied sign-language interpretation or audio-described versions where required.
- [ ] Keep a checklist for all seven 90-minute organizational sessions and six 45-minute public-speaking segments. Until their files are received and tested, keep the media requirement marked **Pending**.

## 5. RFP status to communicate accurately

**Configured for this local demo:** eight module sections; 13 bilingual session briefs with the planned durations; two bilingual lessons; a tagged item; quiz and accommodation example; role accounts; sample media; wellness completion tracking disabled; sample certificate; and a cohort-summary/CSV example.

**Still pending or not fully verified:** the 13 actual provider recordings and companion files; full screen-reader, mobile, 200%/400% zoom, reduced-motion, and forced-colors testing; live Moodle Report Builder reporting; certificate accessibility validation; and production hosting, Canadian data residency, backups, and encryption evidence. The local demo does not prove these production requirements.

## 6. After the demo

- Record failed and untested checks with an owner and follow-up date.
- Request the missing provider files and confirm delivery format and language tracks.
- Rotate the shared demo password before any wider distribution.
- Keep synthetic data in the local demo; do not import real learner records until privacy, hosting, access, and retention controls are approved.
