<?php
$title = 'Terms & Conditions';

$legalTitle   = 'Terms & Conditions';
$legalUpdated = 'December 12, 2026';
$legalIntro   = 'These Terms & Conditions explain the rules for using the BLKBOX PRINT website, creating an account and ordering custom metal prints. Please read them carefully. By creating an account or placing an order, you agree to them.';
$legalOther   = ['href' => 'privacy.php', 'label' => 'Read our Privacy Policy'];

$legalSections = [
    [
        'heading' => 'Who we are',
        'text' => ['BLKBOX PRINT is operated by Blkbox Print LLC (“BLKBOX PRINT”, “we”, “us”). These terms apply to everyone who visits our website, creates an account or orders a print from us (“you”).'],
    ],
    [
        'heading' => 'Your account',
        'text' => ['You must provide accurate information when you create an account and keep it up to date. You are responsible for keeping your password secure and for everything that happens under your account. Please tell us right away if you think someone else has used it.'],
        'list' => [
            'You must be at least 18 years old, or have the permission of a parent or guardian, to create an account.',
            'We may suspend or close an account that is used in a way that breaks these terms or the law.',
        ],
    ],
    [
        'heading' => 'Products and pricing',
        'text' => [
            'We offer custom metal prints in Regular Metal Panels and Premium Metal Panels, in the sizes shown on our Products page. Not every size is available for every panel type. Unavailable sizes are marked and cannot be selected.',
            'Prices are shown in US dollars per print, based on our current price list. We may change prices and availability at any time. A change will not affect an order that we have already confirmed.',
        ],
    ],
    [
        'heading' => 'Your images and content',
        'text' => [
            'Your prints are made from images you provide. You keep ownership of your images. By uploading an image, you give us permission to use it only to produce, check and deliver your order.',
            'You promise that you own the image or have the right to use and print it, and that printing it will not break anyone else’s rights.',
        ],
        'list' => [
            'Do not upload images that are unlawful, hateful, sexually explicit, or that infringe someone else’s copyright, trademark or privacy.',
            'We may decline or cancel any order that includes content we believe breaks these rules, and we will refund any amount you have paid for it.',
        ],
    ],
    [
        'heading' => 'Crop, color and print quality',
        'text' => [
            'The crop frame on our Products page shows the area of your image that will be printed. Only the area inside the frame is printed, so please check your crop before you apply it.',
            'Colors on a screen can look different from colors on metal. Small differences in color, brightness and detail between your screen and your finished print are normal. The quality of a print also depends on the quality and resolution of the image you supply.',
        ],
    ],
    [
        'heading' => 'Orders, shipping and returns',
        'text' => [
            'Placing an item in your cart is not a confirmed order. An order is confirmed only when we accept it. We may decline or cancel an order, for example because of an error in pricing or availability, or a problem with the image supplied.',
            'Because every print is made to order from your own image, we may not be able to accept returns for change of mind. If your print arrives damaged or has a fault caused by us, please contact us and we will work with you to put it right.',
        ],
    ],
    [
        'heading' => 'Reviews',
        'text' => ['You may submit reviews about your prints. Reviews are checked before they appear on our website. By submitting a review, you allow us to display it on our website. Reviews must be honest, relevant and respectful, and we may edit for length or decline to publish any review.'],
    ],
    [
        'heading' => 'Using our website',
        'text' => ['Please use our website only for lawful purposes. Do not try to interfere with it, gain unauthorized access to it or other users’ accounts, or copy or reuse our website design, text or photographs without our written permission.'],
    ],
    [
        'heading' => 'Our responsibility',
        'text' => [
            'We take care to make our website and prints as good as we can, but we cannot promise that the website will always be available or free of errors. To the fullest extent allowed by law, we are not liable for indirect or consequential losses, and our total liability for any order is limited to the amount you paid for that order.',
            'Nothing in these terms limits any rights you have under the law that cannot be limited.',
        ],
    ],
    [
        'heading' => 'Privacy',
        'text' => ['How we collect and use your personal information is explained in our Privacy Policy. By creating an account, you confirm that you have read it.'],
    ],
    [
        'heading' => 'Changes to these terms',
        'text' => ['We may update these terms from time to time. When we do, we will change the date at the top of this page. If you keep using our website after an update, you agree to the updated terms.'],
    ],
    [
        'heading' => 'Contact us',
        'text' => ['Questions about these terms? Contact Blkbox Print LLC by phone at +1 (206) 427-6353 or through blkboxprint.com.'],
    ],
];

include 'shared/header.php';
include 'shared/conditions.php';
include 'shared/footer.php';
