<?php

/**
 * Mentor Service Agreement — legal terms template.
 * Placeholders: {platform_fee_percent}, {mentor_name}, {upi_id}, {invoice_number}, {agreement_date}
 */
return [
    'version' => '2026-12-21',
    'title' => 'Mentor Service Agreement',

    'payout_note' => 'Mentor payout is released weekly: once a session is marked completed on MentorKhoj, its net amount (shown per-session above) is queued for that week\'s payout run — you are paid session-by-session, not held until month-end.',

    'payout_pending_note' => 'Payout details pending — mentor must complete Payouts setup on the MentorKhoj dashboard.',

    'clauses' => [
        [
            'heading' => '1. Parties and Platform Role',
            'body' => 'This Mentor Service Agreement ("Agreement") is entered into between BetterWits Software Private Limited, operating the MentorKhoj platform ("Platform", "we", "us"), and {mentor_name} ("Mentor", "you"). MentorKhoj acts solely as an intermediary marketplace connecting students with mentors. The Platform facilitates discovery, booking, payment collection, and session management but does not employ the Mentor.',
        ],
        [
            'heading' => '2. Linked Customer Invoice',
            'body' => 'This Agreement relates to mentorship services referenced under customer invoice {invoice_number}, dated {agreement_date}. Commercial terms below reflect the gross session value attributable to the Mentor for the line items covered by this Agreement.',
        ],
        [
            'heading' => '3. Platform Fee',
            'body' => 'The Platform charges a service fee of {platform_fee_percent}% on the gross value of each completed mentorship session before payout. This fee covers payment processing, platform infrastructure, customer support, and marketplace operations. The fee is deducted automatically; the Mentor receives the net amount only.',
        ],
        [
            'heading' => '4. Payout Terms',
            'body' => 'Mentor payouts are made to the UPI ID or bank account registered on the Mentor\'s MentorKhoj profile ({upi_id}). Payouts are initiated only after each session is verified as completed on the Platform, and are processed on a weekly cycle: once a session is marked completed, its net amount is queued for release in that week\'s payout run rather than held until the full engagement ends. The Mentor must keep payout details accurate and current. The Platform is not liable for failed transfers due to incorrect payout information supplied by the Mentor.',
        ],
        [
            'heading' => '5. Session Commitment and Buffer Session',
            'body' => 'Under this engagement, the Mentor is assigned {session_count} scheduled mentorship session(s) with the student referenced on this Agreement, for the period commencing {agreement_date} and running through approximately {period_end_date}. In addition to these {session_count} paid session(s), the Mentor shall keep one (1) further buffer/makeup session available during the same period, to be used only as reasonably needed (for example, to accommodate a missed or rescheduled session), at no extra charge to the student and no additional fee payable by the Platform.',
        ],
        [
            'heading' => '6. Scheduling and Availability',
            'body' => 'The Mentor shall remain available for each session strictly as per the schedule mutually agreed with the student through the Platform\'s booking system, and shall give the student and the Platform reasonable advance notice of any proposed change in timing. Repeated unavailability or last-minute cancellations by the Mentor may be treated as a breach of this Agreement.',
        ],
        [
            'heading' => '7. Communication Standards',
            'body' => 'All communication between the Mentor and the student must be professional, timely, and used strictly for mentorship-related purposes. The Mentor shall respond to student and Platform messages within a reasonable time and shall not use Platform communication channels for any purpose unrelated to the mentorship engagement.',
        ],
        [
            'heading' => '8. No Personal Contact Details',
            'body' => 'The Mentor must not share a personal phone number, personal email address, personal social media handle, or any other personal contact detail with the student, and must not accept such details from the student. All scheduling, messaging, and session delivery must take place solely through Platform-provided channels. Exchanging personal contact details removes the Platform\'s ability to track communication and availability, exposes the Mentor to being contacted at any time with no boundary around it, and may affect the accountability and performance measures applied to the Mentor\'s engagement.',
        ],
        [
            'heading' => '9. Daily and Weekly Targets',
            'body' => 'The Mentor shall set clear daily and weekly targets for the student, reviewed and adjusted based on the outcomes of that week\'s assessments, and shall track the student\'s progress against these targets in each subsequent session. Targets and progress must be communicated to the student in a manner they can act on.',
        ],
        [
            'heading' => '10. Student Engagement and Accountability',
            'body' => 'If the student misses a scheduled session, stops responding, or otherwise disengages from the mentorship, the Mentor must proactively attempt to re-establish contact through the Platform\'s communication channels and, where available, the contact details on file, so that accountability is maintained on both sides. Persistent student non-engagement that the Mentor cannot resolve must be flagged to the Platform promptly.',
        ],
        [
            'heading' => '11. Payment Hold for Undelivered Sessions',
            'body' => 'If a student becomes unreachable or unavailable and, as a result, a scheduled session does not take place, the Platform may place that session\'s payout on hold for up to one (1) month while it attempts to reach the student and confirm whether they intend to continue the engagement. No payout is due to the Mentor for a session that is not actually delivered. If the student remains unreachable, or requests a refund and is found entitled to one under the Platform\'s refund policy, the Platform may process that refund in accordance with its terms and policies; in that event, no payout becomes due to the Mentor for the affected session(s), and any amount placed on hold is resolved accordingly. The Platform will inform the Mentor of the outcome once the matter is resolved.',
        ],
        [
            'heading' => '12. Mentor Obligations',
            'body' => 'The Mentor agrees to: (a) maintain an accurate, professional public profile; (b) deliver sessions professionally and on schedule; (c) not solicit or accept off-platform payments from students introduced through MentorKhoj; (d) comply with applicable laws and professional standards; (e) respond promptly to booking and messaging communications through the Platform.',
        ],
        [
            'heading' => '13. Tax and Compliance',
            'body' => 'The Mentor is solely responsible for reporting and remitting all applicable taxes, including income tax and GST if applicable, on amounts received. The Platform does not withhold taxes on behalf of the Mentor unless required by law. Note: Tax Deducted at Source (TDS), if applicable, may be deducted from mentor payouts as required under applicable Government of India tax regulations; any such deduction will be reflected in the net amount paid and is governed by prevailing law, not by Platform discretion.',
        ],
        [
            'heading' => '14. Confidentiality and Data Protection',
            'body' => 'Both parties shall protect confidential information shared during mentorship engagements. The Mentor shall handle student personal data in accordance with applicable privacy laws and MentorKhoj\'s privacy policy. Session content and student information must not be disclosed to third parties without consent.',
        ],
        [
            'heading' => '15. Limitation of Liability',
            'body' => 'To the maximum extent permitted by law, the Platform\'s liability under this Agreement is limited to the net payout amount due for the specific sessions covered. The Platform is not liable for indirect, incidental, or consequential damages arising from mentorship sessions or Mentor conduct.',
        ],
        [
            'heading' => '16. Governing Law',
            'body' => 'This Agreement is governed by the laws of India. Any disputes shall be subject to the exclusive jurisdiction of courts in Patna, Bihar.',
        ],
        [
            'heading' => '17. Electronic Acceptance',
            'body' => 'By continuing to offer services on MentorKhoj and accepting bookings, the Mentor acknowledges and agrees to these terms. This Agreement may be updated by the Platform with reasonable notice; continued use constitutes acceptance of revised terms.',
        ],
    ],
];
