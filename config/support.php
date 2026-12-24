<?php

// Matching vocabulary for the support assistant. Article keywords and question variations are managed in the platform console.
return [
    // Lower bound for a confident answer. Below it the assistant falls back to WhatsApp support.
    'threshold' => 0.42,

    // Greetings and thanks get a friendly reply instead of the fallback. They are not stored.
    'smalltalk' => [
        'greeting' => ['words' => ['hi', 'hello', 'hey', 'salam', 'assalam', 'alaikum', 'aoa', 'asalam', 'walaikum', 'good', 'morning', 'evening', 'afternoon', 'o'], 'reply' => 'Hello! Ask me about registration, prices, products, stock, invoices, the customer khata or your subscription.'],
        'thanks' => ['words' => ['thanks', 'thank', 'thankyou', 'shukriya', 'shukria', 'jazakallah', 'ok', 'okay', 'great', 'you', 'so', 'much', 'very', 'bohat', 'bahut', 'nice', 'good'], 'reply' => "You're welcome. Is there anything else I can help you with?"],
    ],

    // Multi-word phrases rewritten before tokenizing.
    'phrases' => [
        'sign up' => 'register', 'signup' => 'register', 'sign-up' => 'register', 'create account' => 'register account', 'open account' => 'register account',
        'log in' => 'login', 'log-in' => 'login', 'sign in' => 'login', 'sign-in' => 'login', 'signin' => 'login',
        'log out' => 'logout', 'sign out' => 'logout',
        'e mail' => 'email', 'e-mail' => 'email', 'whats app' => 'whatsapp',
        'not working' => 'issue', 'does not work' => 'issue', "doesn't work" => 'issue', 'kaam nahi' => 'issue',
        'set up' => 'setup', 'kitne paise' => 'price', 'how much' => 'price much',
        'free trial' => 'free trial', 'customer care' => 'support', 'help line' => 'support',
        'point of sale' => 'invoice', 'cash memo' => 'invoice',
    ],

    // Words that carry no meaning for matching. Roman Urdu fillers are included.
    'stopwords' => ['a', 'an', 'the', 'is', 'are', 'am', 'was', 'were', 'be', 'been', 'do', 'does', 'did', 'i', 'me', 'my', 'mine', 'we', 'our', 'you', 'your', 'it', 'its', 'this', 'that', 'these', 'those', 'to', 'of', 'in', 'on', 'at', 'for', 'with', 'from', 'by', 'and', 'or', 'but', 'if', 'so', 'can', 'could', 'would', 'should', 'will', 'shall', 'may', 'might', 'must', 'how', 'what', 'which', 'who', 'whom', 'when', 'where', 'why', 'there', 'here', 'please', 'pls', 'plz', 'want', 'need', 'like', 'just', 'some', 'any', 'get', 'got', 'have', 'has', 'had', 'there', 'about', 'into', 'also', 'very', 'much', 'many', 'tell', 'know', 'hi', 'hello', 'hey', 'salam', 'assalam', 'alaikum', 'aoa', 'kya', 'kaise', 'kese', 'kaisay', 'hai', 'hain', 'ho', 'ka', 'ki', 'ke', 'ko', 'se', 'mein', 'main', 'mai', 'par', 'pe', 'aur', 'ya', 'kar', 'karen', 'karein', 'kare', 'karna', 'sakta', 'sakte', 'sakti', 'mujhe', 'humein', 'apna', 'apni', 'apne', 'yeh', 'ye', 'woh', 'wo', 'kahan', 'kab', 'kyun', 'kyu', 'raha', 'rahi', 'rahe'],

    // Synonyms resolved to one canonical token.
    'synonyms' => [
        'bill' => 'invoice', 'bills' => 'invoice', 'billing' => 'invoice', 'receipt' => 'invoice', 'memo' => 'invoice', 'invoicing' => 'invoice', 'challan' => 'invoice',
        'inventory' => 'stock', 'stocks' => 'stock', 'godown' => 'stock', 'maal' => 'stock', 'quantity' => 'stock',
        'item' => 'product', 'items' => 'product', 'goods' => 'product', 'article' => 'product', 'catalog' => 'product', 'catalogue' => 'product', 'saman' => 'product', 'service' => 'product', 'services' => 'product',
        'cost' => 'price', 'costs' => 'price', 'fee' => 'price', 'fees' => 'price', 'charge' => 'price', 'charges' => 'price', 'pricing' => 'price', 'rate' => 'price', 'rates' => 'price', 'qeemat' => 'price', 'qimat' => 'price', 'paise' => 'price', 'rupees' => 'price', 'pkr' => 'price', 'expensive' => 'price', 'cheap' => 'price',
        'package' => 'plan', 'packages' => 'plan', 'subscription' => 'plan', 'subscriptions' => 'plan', 'membership' => 'plan',
        'mufat' => 'free', 'muft' => 'free', 'gratis' => 'free',
        'staff' => 'employee', 'worker' => 'employee', 'workers' => 'employee', 'cashier' => 'employee', 'salesman' => 'employee', 'user' => 'employee', 'users' => 'employee', 'team' => 'employee', 'mulazim' => 'employee',
        'client' => 'customer', 'clients' => 'customer', 'buyer' => 'customer', 'grahak' => 'customer',
        'udhaar' => 'khata', 'udhar' => 'khata', 'credit' => 'khata', 'ledger' => 'khata', 'hisab' => 'khata', 'debt' => 'khata', 'owe' => 'khata', 'owes' => 'khata', 'outstanding' => 'khata',
        'signin' => 'login', 'logon' => 'login',
        'signup' => 'register', 'registration' => 'register', 'join' => 'register', 'enroll' => 'register',
        'forgot' => 'password', 'forgotten' => 'password', 'pass' => 'password', 'pin' => 'password',
        'safe' => 'secure', 'safety' => 'secure', 'security' => 'secure', 'privacy' => 'secure', 'private' => 'secure', 'protected' => 'secure', 'hack' => 'secure', 'hacked' => 'secure',
        'android' => 'mobile', 'iphone' => 'mobile', 'ios' => 'mobile', 'phone' => 'mobile', 'smartphone' => 'mobile', 'tablet' => 'mobile', 'ipad' => 'mobile',
        'bug' => 'issue', 'error' => 'issue', 'problem' => 'issue', 'broken' => 'issue', 'crash' => 'issue', 'glitch' => 'issue', 'masla' => 'issue',
        'helpline' => 'support', 'agent' => 'support', 'human' => 'support', 'person' => 'support', 'representative' => 'support', 'call' => 'support',
        'report' => 'report', 'reports' => 'report', 'analytics' => 'report', 'statistics' => 'report', 'stats' => 'report', 'summary' => 'report',
        'make' => 'create', 'generate' => 'create', 'new' => 'create', 'banaye' => 'create', 'banana' => 'create', 'banaen' => 'create', 'banayen' => 'create', 'add' => 'create',
        'upgrade' => 'renew', 'extend' => 'renew', 'renewal' => 'renew',
        'pay' => 'payment', 'paying' => 'payment', 'paid' => 'payment', 'transfer' => 'payment', 'easypaisa' => 'payment', 'jazzcash' => 'payment',
        'shop' => 'business', 'store' => 'business', 'dukan' => 'business', 'company' => 'business', 'firm' => 'business',
        'photo' => 'image', 'photos' => 'image', 'picture' => 'image', 'pic' => 'image', 'tasveer' => 'image',
        'app' => 'platform', 'application' => 'platform', 'software' => 'platform', 'website' => 'platform', 'site' => 'platform', 'system' => 'platform',
    ],
];
