# ExpressYourMind

> **Conquer exam anxiety and blank-outs by explaining topics out loud or in writing—with real-time freeze detection, a 15-second panic reset, and smart gap tracking.**

🌐 **Live Demo:** [https://expressyourmind.freedev.app](https://expressyourmind.freedev.app)  
🏆 **Built for:** Ryze Hacks 2026 — *Student Wellbeing & Productivity* (High School Division)

---

## Why ExpressYourMind?

Students often reread notes passively, feel confident, and then freeze during oral or written exams. Existing tools fall short:
- **AI Chatbots** give away answers passively instead of forcing students to recall and explain.
- **Flashcard Apps** drill isolated fragments without practicing spoken flow or handling exam stress.
- **Timer / Wellbeing Apps** aren't connected to what the student is actually studying.

**ExpressYourMind** merges active recall (Feynman technique) with real-time stress coaching in one calm workspace.

---

## Key Features

- **Living Knowledge Constellation:** As you speak or type, hidden mystery concepts (`Concept #1..5`) unlock live on an interactive SVG map when you mention key stems/ideas—turning revision into a rewarding visual flow.
- **Monologue & AI Interview (Q&A) Modes:** Explain freely from scratch, or let the AI Study Partner ask guiding exam questions without repeating itself.
- **Real-Time Freeze & Stress Detector:** Tracks long speaking silences (`7s+`), typing pauses (`8s+`), and nervous `Backspace` bursts—supporting both **Voice Mic** (`Web Audio API` + `SpeechRecognition`) and **Typed Mode**.
- **15-Second Panic Breathing Reset:** If your mind goes blank, pause the timer with a guided **4-4-4 breathing overlay** and optional procedural Web Audio ambience (soft rain or mechanical clock).
- **Comprehensive AI Diagnosis & 45s Defense:**
  - Categorized breakdown: **Nailed It**, **Needs Clarity**, and **Missing Concepts**.
  - **Voice Replay & Silence Markers:** Listen back to your recording and jump straight to pauses.
  - **45s Follow-Up Defense & Plain-English Jargon Check:** Answer a follow-up question or simplify textbook terms for bonus XP.
  - **60s Ideal Model Answer:** Covers every omitted concept in natural spoken language.
- **The Gap Vault & Confidence Curve:** Missing concepts save automatically to MySQL (`knowledge_gaps`). Track score progression, freeze reduction, before/after stress levels, daily streaks, and 8 unlockable milestones.
- **4 Languages & Installable PWA:** Instant UI + speech recognition + AI feedback in **English, Polish, Spanish, and German**, with Light/Dark theme, textbook photo upload, offline `.html` cheat-sheet export, and PWA support.
- **Safe 1-Click Demo Isolation:** Visitors can test every feature on the Demo Profile instantly—new demo attempts stay isolated inside their own PHP session without polluting the shared MySQL demo data.

---

## Tech Stack

- **Frontend:** HTML5, Tailwind CSS, Vanilla JavaScript, Chart.js, Lucide Icons, Web Audio API, Web Speech API
- **Backend:** PHP 8 (`PDO` prepared statements, `cURL`, session auth)
- **Database:** MySQL (`users`, `sessions`, `knowledge_gaps`)
- **AI Engine:** Adaption Labs API (`gemma-4-26b-a4b-it` for text/JSON & `qwen3.5-397b` for textbook photo vision)

---

## Local / Self-Hosting Setup

1. Clone this repository and import `sql/schema.sql` into your MySQL database.
2. Copy `config.example.php` to `config.php` and fill in your MySQL credentials and Adaption API key. *(Never commit `config.php`.)*
3. Host over **HTTPS** (required by browsers for microphone access).

---

## Data & Privacy

- Transcripts, study notes, and uploaded photos are sent to the **Adaption Labs API** for real-time AI analysis.
- Account details, session history, and Gap Vault records are stored in this app's MySQL database. Deleting your account in Profile settings removes those records from the app's database; data handling and retention by the external AI provider are governed by that provider's policies.

---

## Credits & AI Usage Disclosure

- **External APIs & Libraries:** Adaption Labs API, Tailwind CSS, Chart.js, Lucide Icons, Plus Jakarta Sans & JetBrains Mono fonts.
- **AI Assistance Disclosure:** In accordance with Ryze Hacks 2026 rules, an AI coding assistant was used during development to brainstorm UX flows, structure PHP/JS modules, and refine translations, while architecture decisions, testing, database setup, and debugging were carried out by the author.