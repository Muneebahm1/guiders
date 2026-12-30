# The Guiders Portal – Client Requirements (v7 batch)

Received: 2026-12-24
Status key: `[ ]` not started · `[~]` in progress · `[x]` done
Size: **S** quick win · **M** medium · **L** large

Every file changed for these items is also copied into `update/v7/` (same path) for the live site.

---

## 1. Student Profile – New Sections

| ID | Status | Size | Requirement | Notes |
|---|---|---|---|---|
| 1.1 | [ ] | M | **Student profile**: show the details entered when the follow-up/lead was converted to a registered student | The data already exists on the lead; show it on the student detail page |
| 1.2 | [ ] | S | **Processing email ID**: store the email account the company creates for each student (email and password/notes) | New field(s) on the student |
| 1.3 | [ ] | M | **Student contract upload**: the counselor uploads the signed contract; processing team and admin can view it | Clarify Q2 |
| 1.4 | [ ] | M | **Options for this profile**: the processing team builds a shortlist of opportunities per student to apply to later | Options can later become applications |
| 1.5 | [x] | L | **Interview date and reminder pop-up**: the processing team enters the interview date, time and requirements; a pop-up appears for the counselor, partner company and representative | Pop-up shows (a) when the processing team adds or updates the interview and (b) 2 days before the interview |

## 2. Student Journey Tracking – Changes

| ID | Status | Size | Requirement | Notes |
|---|---|---|---|---|
| 2.1 | [x] | M | **Application**: add **Missing Documents** and **Remarks**, for when requirements change or more documents are needed | Extends the existing stage notes |
| 2.2 | [x] | M | **Tuition fee tracking** statuses: Tuition Fee Due → Payment in Process → Partially Paid → Tuition Fee Paid → Payment Confirmation Pending | The current fee status is calculated automatically (Not Set/Overdue/Partially Paid/Paid). Clarify Q4 |
| 2.3 | [x] | M | **Ministry documentation tracking** (new, separate): Documents Required → Documents Prepared → Documents Submitted to Ministry → Under Process → Approved → Rejected / Corrections Required | New field and history |
| 2.4 | [x] | L | **Final stage, case report**: after clearance and case completion, the admin reviews the case and a full case report is kept (whole journey, documents, payments, notes) | Builds on Clearance |

## 3. Invoice Upgrades

| ID | Status | Size | Requirement | Notes |
|---|---|---|---|---|
| 3.1 | [ ] | S | **Delete invoice** if it was created by mistake | There is no delete route yet |
| 3.2 | [ ] | M | **Invoice for a manual name**: any person, not linked to a lead or student | |
| 3.3 | [ ] | L | **Finance payment confirmation**: admin or processing team checks the payment against the invoice number and confirms it | Roles: admin, processing_team |
| 3.4 | [ ] | L | **Payment confirmation receipt**, available once confirmed, printed in **2 copies on one page**: STUDENT COPY and OFFICE COPY | Layout below |

**Receipt layout (each copy):**
- Title: "Cash Receipt"
- Date · Amount Received From · Client · Amount · Purpose of Payment
- Account box: Total Amount Due · Amount Paid · Balance Due
- Payment Made By box: Cash · Online Transfer · Others
- Amount Received By
- Signatures: "Authorized Signatures" (left), "Authorized Signatures / Stamp" (right)
- Vertical right sidebar: **THE GUIDERS OVERSEAS EDUCATIONAL SERVICES PVT LTD**, Business Address: Office# 12, 4th Floor Trade Center B Block Gulberg Green Islamabad

## 4. Client Online Meetings

| ID | Status | Size | Requirement | Notes |
|---|---|---|---|---|
| 4.1 | [x] | M | The counselor schedules a **Zoom / Google Meet** meeting (platform, link, date, time, conducted by, with student or company, agenda) | New module |
| 4.2 | [x] | M | The meeting shows for the person conducting it; the admin gets a full **client meeting record** | List, filters, outcome notes |

## 5. Contract Changes

| ID | Status | Size | Requirement | Notes |
|---|---|---|---|---|
| 5.1 | [x] | S | **Delete contract** if it is invalid or faulty | |
| 5.2 | [x] | M | **Edit contract** after creation (counselor or admin), with each change listed with its date and who made it (edit history) | |
| 5.3 | [x] | S | **Remove "(optional)"** from "Requirements to be fulfilled by student" | Used in `contracts/create`, `show`, `pdf` |
| 5.4 | [x] | S | **Additional notes** field on contract creation, optional | Shown in the contract only when filled |
| 5.5 | [x] | M | **A better-looking contract**, with the **company logo as a watermark** | Logo from Company Settings |
| 5.6 | [x] | M | **Student Declaration** page added at the end of the contract | Content below |

**Student Declaration page content:**
- Header: THE GUIDERS · OVERSEAS EDUCATIONAL SERVICES (PVT.) LTD. · logo · "STUDENT DECLARATION"
- Details table (filled when the data is available, otherwise a blank line): Student's Full Name · Father's/Guardian's Name · Passport/CNIC No. · Proposed University · Programme · Date
- "I, the undersigned, am seeking admission to a university programme in ______ (country of enrolment), and I hereby declare that:"
  1. All the information and documents I have provided for my admission are true, genuine and complete, and I am responsible for any consequences if any of them is found to be false or incorrect.
  2. I understand that The Guiders' responsibility is limited to my university enrolment and admission processing in the country of my enrolment.
  3. After I reach the country of my enrolment, I am responsible for following all rules and regulations of the relevant ministries and authorities of that country and of my university, and I will comply with them completely.
  4. The Guiders is not responsible for any of my actions or conduct in that country.
  5. I have fully understood this declaration, and I am proceeding with my admission voluntarily and with my own free will.
  (The key phrases are highlighted in red/bold.)
- Student's Acknowledgement: Student's Signature · Printed Name · Date · Parent/Guardian · Relationship
- For Official Use – The Guiders: Received by · Designation · Signature · Company Stamp · Date

## 6. Follow-ups

| ID | Status | Size | Requirement | Notes |
|---|---|---|---|---|
| 6.1 | [x] | S | **Delete follow-up** | There is no delete route yet |

## 7. Partner Companies / Representatives

| ID | Status | Size | Requirement | Notes |
|---|---|---|---|---|
| 7.1 | [x] | L | A representative **registers students through a form** and picks the opportunities they're interested in | The `partner` role exists |
| 7.2 | [x] | M | The representative can **track the journey** of their own students | Partner-only view |
| 7.3 | [x] | M | These leads count as **confirmed admissions** and go straight to the processing team | Workflow |
| 7.4 | [ ] | L | **Email new opportunities** to selected companies or representatives | Clarify Q5 |
| 7.5 | [ ] | M | **Deadline reminder email** for a specific opportunity's last date | |

## 8. Weekly Reports for the Main Admin

| ID | Status | Size | Requirement | Notes |
|---|---|---|---|---|
| 8.1 | [x] | L | **Processing team weekly summary**: enrolled students, who registered each one, whether work has started, and the opportunities selected | Clarify Q3 |
| 8.2 | [x] | M | **Counselor weekly summary**: leads each counselor generated or worked on, submitted to the admin | |

---

## Open Questions for the Client

| # | Question | Affects |
|---|---|---|
| Q1 | ~~Interview pop-up timing~~ **Answered:** when the interview is added or updated, and again 2 days before. Assumed: only that student's counselor/partner see it, and it can be dismissed once seen | 1.5 |
| Q2 | Is the contract upload a scanned signed copy kept alongside the contract the system generates? | 1.3 |
| Q3 | Are weekly reports generated automatically (which day?), or submitted by hand by the processing team or counselor? | 8.1, 8.2 |
| Q4 | Should the tuition fee status be set by hand (as in their list) instead of being calculated from installments? | 2.2 |
| Q5 | Should partner emails use the current SMTP? Is a bulk-send limit needed? | 7.4, 7.5 |

## Suggested Order

1. **Quick wins:** 5.1, 5.3, 5.4, 6.1, 3.1, 1.2
2. **Contract package:** 5.2, 5.5, 5.6
3. **Journey tracking:** 2.1, 2.2, 2.3
4. **Invoices and receipts:** 3.2, 3.3, 3.4
5. **Student profile:** 1.1, 1.3, 1.4, 1.5
6. **Meetings:** 4.1, 4.2
7. **Partner portal and emails:** 7.1–7.5
8. **Reports and case closure:** 8.1, 8.2, 2.4
