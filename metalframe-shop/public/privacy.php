<?php
$title = 'Privacy Policy';

$legalTitle   = 'Privacy Policy';
$legalUpdated = 'December 15, 2026';
$legalIntro   = 'Your images and details matter to us. This policy explains what personal information BLKBOX PRINT collects, how we use it, and the choices you have.';
$legalOther   = ['href' => 'terms.php', 'label' => 'Read our Terms & Conditions'];

$legalSections = [
    [
        'heading' => 'Information we collect',
        'text' => ['We collect only the information we need to run our website and make your prints.'],
        'list' => [
            'Account details: your full name, email address, phone number and password. Your password is stored in a scrambled (hashed) form, so we cannot read it.',
            'Order details: the panel type, size and quantity you choose, and the image you provide for printing.',
            'Reviews: the text of any review you send us.',
            'Technical information: basic information your browser sends to us, such as your device type and the pages you visit.',
        ],
    ],
    [
        'heading' => 'How we use your information',
        'list' => [
            'To create and manage your account.',
            'To produce, check and deliver your prints, and to contact you about your order.',
            'To keep our website secure and prevent misuse.',
            'To show approved reviews on our website.',
            'To meet our legal and accounting obligations.',
        ],
    ],
    [
        'heading' => 'Your images',
        'text' => ['The images you provide are used only to make your order. We do not use your images for advertising, and we do not display them publicly without your permission.'],
    ],
    [
        'heading' => 'Who we share information with',
        'text' => [
            'We do not sell your personal information. We share it only with trusted companies that help us run our business, such as hosting, payment and delivery providers, and only as much as they need to do their work. We may also share information when the law requires it.',
        ],
    ],
    [
        'heading' => 'Cookies and local storage',
        'text' => ['We use a session cookie to keep your cart, sign-in and security checks working while you browse. Your browser also stores your light or dark theme choice on your device so we can remember it next time. We do not use these to track you across other websites.'],
    ],
    [
        'heading' => 'How long we keep information',
        'text' => ['We keep your account information for as long as your account is open. We keep order records for as long as we need them for customer service, tax and legal reasons, and then delete or anonymize them.'],
    ],
    [
        'heading' => 'Keeping your information safe',
        'text' => ['We use reasonable technical and organizational measures to protect your information, including hashed passwords and secure sessions. No website can be completely secure, so please choose a strong password and keep it private.'],
    ],
    [
        'heading' => 'Your choices',
        'text' => ['You can ask us to see, correct or delete the personal information we hold about you, or to close your account, by contacting us. We will respond as quickly as we can and as the law requires.'],
    ],
    [
        'heading' => 'Children',
        'text' => ['Our website is not directed to children under 13, and we do not knowingly collect personal information from them. If you believe a child has given us personal information, please contact us and we will delete it.'],
    ],
    [
        'heading' => 'Changes to this policy',
        'text' => ['We may update this policy from time to time. When we do, we will change the date at the top of this page.'],
    ],
    [
        'heading' => 'Contact us',
        'text' => ['Questions about your privacy? Contact Blkbox Print LLC by phone at +1 (206) 427-6353 or through blkboxprint.com.'],
    ],
];

include 'shared/header.php';
include 'shared/conditions.php';
include 'shared/footer.php';
