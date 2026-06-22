# Product Requirement Document (PRD) - Yaski Member Portal & Management System

## Problem Statement

Yaski (Yayasan ... ) manages a large network of christian healthcare facilities (Fasyankes) across Indonesia, coordinating membership administrative procedures, official MOUs, worker verifications (Paklaring), professional training workshops, and inhouse training requests. 

Historically, managing these operations manually led to several critical pain points:
1. **Membership Verification Delay**: Uploading, reviewing, and tracking validation states of MOUs and Paklaring files via manual communication channels (email, chat) was slow and error-prone.
2. **Workshop Registration and Payment Friction**: Registering multiple staff members (Peserta) for workshops required manual bank transfer reconciliation and paper receipt issuance.
3. **Inefficient Certificate Production**: Generating certificates individually for hundreds of participants, aligning the names, instansi names, certificate numbers, and generating verifiable authentication QR codes was highly repetitive and subject to typos.
4. **Lack of Self-Service Verifiability**: Third parties had no secure way to verify the authenticity of a certificate, Paklaring, or official inhouse training surat tugas/balasan.

## Solution

The **Yaski Member Portal & Management System** is a unified digital platform built with Laravel to streamline administration for both Yaski Administrators and Member Fasyankes:
1. **Digital Membership Portal**: Self-service profile updates, MOU tracking, and Paklaring uploads with automated verification workflows.
2. **Multi-Participant Workshop Registration**: Fasyankes representatives can register multiple participants under one transaction invoice with automated payment processing via Midtrans Snap.
3. **Dynamic Certificate Generator Engine**: Administrative tools to customize certificate templates by setting precise coordinates, colors, and font sizes for names, numbers, instansi, and dynamic validation QR codes. Includes bulk generation, real-time preview, and bulk ZIP/PDF compilation.
4. **Public Verification System**: QR-code-enabled verification pages allowing third parties to instantly validate certificates, Paklaring documents, and Inhouse Training assignment or response letters.
5. **Inhouse Training Request Tracker**: Multi-stage proposal approval workflow supporting reply letters (file_balasan) and assignment letters (file_tugas).
6. **VPS Request & Billing Portal**: Allows member Fasyankes to request virtual private servers, starting with a 7-day trial period activated upon admin approval (ACC). Members can extend the VPS by paying a yearly subscription of Rp 3.000.000 via Midtrans Snap.


---

## User Stories

### A. Fasyankes Administrator (Member Portal)
1. As a Fasyankes administrator, I want to register an account and specify our facility's details (code, name, class, type, province, regency, and director name), so that we are officially recognized in the Yaski system.
2. As a Fasyankes administrator, I want to upload our MOU document, so that we can maintain our active partnership status.
3. As a Fasyankes administrator, I want to upload worker verification documents (Paklaring), so that our staff credentials can be validated.
4. As a Fasyankes administrator, I want to invite and manage Sub-Users, so that staff members can help manage registrations or training events.
5. As a Fasyankes administrator, I want to update our facility details and contact information, so that our profile remains accurate and up-to-date.

### B. Workshop Registration & Attendance
6. As a Fasyankes representative, I want to browse available workshops on the public page, so that I can see their agendas, TOR, and pricing packages.
7. As a Fasyankes representative, I want to register multiple participants under a single transaction, so that I can register our team in one go.
8. As a Fasyankes representative, I want to select uniform sizes and package options for each participant, so that Yaski can prepare registration packages correctly.
9. As a Fasyankes representative, I want to pay for the registration using Midtrans Snap (virtual accounts, cards, e-wallets), so that the transaction is instantly verified and confirmed.
10. As a Workshop participant, I want to check in at the venue by scanning a presence link or registration QR code, so that my attendance is recorded.
11. As a Workshop participant, I want to view and download our workshop materials, so that I can follow the training curriculum.

### C. Certificates & Documents Management
12. As a Yaski Administrator, I want to upload front and back PNG templates for certificates for each workshop, so that certificates use event-specific designs.
13. As a Yaski Administrator, I want to define coordinate positions (X, Y), font sizes, colors, and enable/disable toggles for names, certificate numbers, instansi, and QR codes on the certificate template, so that they render perfectly across different template layouts.
14. As a Yaski Administrator, I want to preview certificate generation in real-time, so that I can ensure the text is properly aligned and readable.
15. As a Yaski Administrator, I want to generate certificates in bulk or regenerate them for all participants of a workshop, so that certificates are ready shortly after the event concludes.
16. As a Yaski Administrator, I want to monitor the progress of bulk generation and download all certificates in a single ZIP containing PDF format, so that I can manage offline distribution if needed.
17. As a participant or Fasyankes representative, I want to download our official workshop certificate in PDF format directly from our portal, so that we have digital proof of attendance.
18. As a third-party verifier, I want to scan the QR code printed on a certificate, so that I can instantly verify its authenticity and view the verified participant's details on Yaski's public validation portal.

### D. Inhouse Training Requests
19. As a Fasyankes administrator, I want to submit a request for inhouse training by uploading our request letter and defining the activity name, so that Yaski can review our proposal.
20. As a Yaski Administrator, I want to view all incoming inhouse training requests, approve or reject them, and upload an official reply letter (Surat Balasan), so that the requesting facility is notified of our decision.
21. As a Fasyankes administrator, I want to view the status of our request and download Yaski's reply letter (Surat Balasan), so that we can coordinate the training schedule.
22. As a Fasyankes administrator, I want to upload the official Assignment Letter (Surat Tugas) for the training, so that Yaski can verify the list of assigned speakers and facilitators.
23. As a third-party verifier, I want to access the public verification URL for the training letters, so that I can confirm the legitimacy of the training assignments.

### E. VPS Requests
24. As a Fasyankes administrator, I want to request a VPS trial by defining Winbox credentials (username, password) and cPanel credentials (username, password), without requiring any upfront payment.
25. As a Yaski Administrator, I want to view all pending VPS requests, approve (ACC) them by entering the assigned IP Tunnel address, which automatically activates a 7-day trial period.
26. As a Fasyankes administrator, I want to view my approved VPS credentials, IP Tunnel, and the trial expiration date on our portal.
27. As a Fasyankes administrator, I want to extend/pay for the VPS subscription (Rp 3.000.000/year) via Midtrans at any time during or after the trial period.
28. As a Fasyankes administrator, I want to receive an automatically generated invoice PDF once the subscription payment is successfully processed.


---

## Implementation Decisions

### 1. Architectural Stack & Core Libraries
* **Framework**: Laravel 9.x / 10.x MVC architecture.
* **Authentication & Authorization**: `spatie/laravel-permission` for managing administrative roles (Admin) vs member roles (Fasyankes, Sub-User).
* **Database & ORM**: Eloquent ORM mapping relationships between facilities, workshops, payments, and generated certificates.
* **Certificate Generation (GD Engine & FPDF)**:
  * Uses the PHP GD extension to draw dynamic text (using TrueType fonts) and BaconQrCode directly onto the front-page template image.
  * Uses `FPDF` to merge the dynamically created front PNG with the static back-page PNG into a multi-page PDF document for downloading.
* **Payment Integration**: Midtrans Snap API integration, mapping transaction states through webhooks to update registration and participant statuses dynamically.

### 2. Domain Data Model & Key Relationships
```mermaid
erDiagram
    User ||--o| Fasyankes : "has profile"
    User ||--o| Mou : "signs"
    User ||--o| Paklaring : "uploads"
    User ||--o# InhouseTrainingRequest : "requests"
    
    Workshop ||--o{ Paket : "offers"
    Workshop ||--o{ Transaction : "associates"
    Workshop ||--o{ WorkshopMaterial : "contains"
    Workshop ||--o| WorkshopSetting : "customizes certificate"
    
    Transaction ||--o{ Peserta : "registers"
    Peserta ||--o| Sertifikat : "earns"
```

* **Fasyankes**: Belongs to `User`. Connects with `provinces` and `regencies` to maintain administrative regional mapping.
* **Transaction**: Uses UUID. Tracks payment details (`snap_token`, `order_id`, `stts` for payment status).
* **Peserta**: Belongs to `Transaction`. Holds individual details (name, package, uniform size, status).
* **Sertifikat**: Uses UUID. Belongs to `Peserta` and `Workshop`. Stores filenames of generated front and back certificate images.
* **WorkshopSetting**: Holds visual mapping configuration (X/Y coordinates, fonts, colors, and enabled statuses) for dynamically overlaying participant metadata onto certificate templates.

### 3. API & Webhook Contract (Midtrans Callback)
* **Endpoint**: `POST /payments/midtrans-notification`
* **Handler**: `PaymentCallbackController@receive`
* **Logic**: Parse Midtrans payload, verify signature key authenticity, map payment status (`capture`, `settlement`, `pending`, `deny`, `expire`, `cancel`), and transition the corresponding `Transaction` and `Peserta` records to paid status (`stts = 'lunas'`).

---

## Testing Decisions

### 1. Test Seams
To maintain high confidence without high implementation overhead, testing will target the following critical seams:
* **Midtrans Webhook Callback Seam**: Testing the `PaymentCallbackController` by mocking HTTP requests with simulated payloads (valid/invalid signatures, various transaction statuses) and asserting database state transitions for transactions and participants.
* **Certificate Generation Input-to-Output Seam**: Testing `CertificateGeneratorService` by passing mock certificate settings (coordinates, font configuration) and verifying that the GD engine successfully handles template images, overlays the data without throwing exceptions, and updates the database records with valid filenames.
* **Inhouse Training Request State Seam**: Testing the transitions of request states (`pending` -> `disetujui` / `ditolak`) and verifying document validation rules.

### 2. Prior Art & Setup
* **Framework**: PHPUnit integrated within Laravel's default test runner (`tests/Feature` and `tests/Unit`).
* **Mocking**: Utilizing standard Laravel mocking capabilities (`Event::fake()`, `Http::fake()`, and storage mocking `Storage::fake('public')`).

---

## Out of Scope

The current scope of the application specifically excludes the following features:
* **Mobile Applications**: The application is strictly optimized as a web portal; mobile access is facilitated through responsive web views only.
* **Visual Certificate Editor**: A drag-and-drop coordinate selector UI is not part of this release. Settings coordinates must be entered manually as pixel measurements in the form.
* **Automated Accounting/Ledger**: Financial analysis, automated tax processing, or complex bookkeeping features are handled externally; the platform only tracks payment status via Midtrans.
* **Custom Email Designer**: Email notifications use standard Laravel templates and do not support dynamic styling options within the admin panel.

---

## Further Notes

* **Performance Optimization**: Because bulk certificate generation is computationally heavy (running image manipulations for hundreds of participants), future enhancements should offload these tasks to background queues (`Queue::push`) or implement chunk-based asynchronous UI calls to prevent execution timeout issues.
