<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines (বাংলা)
    |--------------------------------------------------------------------------
    |
    | ভ্যালিডেশন 규মের ডিফল্ট ত্রুটি বার্তা — বাংলা অনুবাদ।
    |
    */

    'accepted' => ':attribute গ্রহণ করা আবশ্যক।',
    'accepted_if' => ':other = :value হলে :attribute গ্রহণ করা আবশ্যক।',
    'active_url' => ':attribute একটি সঠিক URL হতে হবে।',
    'after' => ':attribute অবশ্যই :date তারিখের পরের হতে হবে।',
    'after_or_equal' => ':attribute অবশ্যই :date তারিখের পরের বা সমান হতে হবে।',
    'alpha' => ':attribute-এ শুধুমাত্র অক্ষর থাকতে পারবে।',
    'alpha_dash' => ':attribute-এ শুধুমাত্র অক্ষর, সংখ্যা, ড্যাশ ও আন্ডারস্কোর থাকতে পারবে।',
    'alpha_num' => ':attribute-এ শুধুমাত্র অক্ষর ও সংখ্যা থাকতে পারবে।',
    'any_of' => ':attribute সঠিক নয়।',
    'array' => ':attribute একটি অ্যারে হতে হবে।',
    'array_keys' => ':attribute-এ শুধুমাত্র এই কীগুলো থাকতে পারবে: :values।',
    'ascii' => ':attribute-এ শুধুমাত্র একক-বাইট অক্ষর ও সংখ্যা থাকতে পারবে।',
    'base64' => ':attribute একটি সঠিক Base64 স্ট্রিং হতে হবে।',
    'before' => ':attribute অবশ্যই :date তারিখের আগের হতে হবে।',
    'before_or_equal' => ':attribute অবশ্যই :date তারিখের আগের বা সমান হতে হবে।',
    'between' => [
        'array' => ':attribute-এ :min থেকে :max টি আইটেম থাকতে হবে।',
        'file' => ':attribute :min থেকে :max কিলোবাইটের মধ্যে হতে হবে।',
        'numeric' => ':attribute :min থেকে :max এর মধ্যে হতে হবে।',
        'string' => ':attribute :min থেকে :max অক্ষরের মধ্যে হতে হবে।',
    ],
    'boolean' => ':attribute অবশ্যই true বা false হতে হবে।',
    'can' => ':attribute-এ অনুমোদিত নয় এমন মান রয়েছে।',
    'confirmed' => ':attribute নিশ্চিতকরণ মেলে না।',
    'contains' => ':attribute-এ প্রয়োজনীয় মানটি নেই।',
    'current_password' => 'পাসওয়ার্ডটি সঠিক নয়।',
    'date' => ':attribute একটি সঠিক তারিখ হতে হবে।',
    'date_equals' => ':attribute অবশ্যই :date তারিখের সমান হতে হবে।',
    'date_format' => ':attribute অবশ্যই :format ফরম্যাটে হতে হবে।',
    'decimal' => ':attribute-এ :decimal দশমিক স্থান থাকতে হবে।',
    'declined' => ':attribute প্রত্যাখ্যান করতে হবে।',
    'declined_if' => ':other = :value হলে :attribute প্রত্যাখ্যান করতে হবে।',
    'different' => ':attribute ও :other ভিন্ন হতে হবে।',
    'digits' => ':attribute অবশ্যই :digits সংখ্যার হতে হবে।',
    'digits_between' => ':attribute :min থেকে :max সংখ্যার মধ্যে হতে হবে।',
    'dimensions' => ':attribute-এর ছবির মাত্রা সঠিক নয়।',
    'distinct' => ':attribute-এ ডুপ্লিকেট মান রয়েছে।',
    'doesnt_contain' => ':attribute-এ এগুলোর কোনোটিই থাকতে পারবে না: :values।',
    'doesnt_end_with' => ':attribute এইগুলোর দিয়ে শেষ হতে পারবে না: :values।',
    'doesnt_start_with' => ':attribute এইগুলোর দিয়ে শুরু হতে পারবে না: :values।',
    'email' => ':attribute একটি সঠিক ইমেইল ঠিকানা হতে হবে।',
    'encoding' => ':attribute অবশ্যই :encoding এনকোডেড হতে হবে।',
    'ends_with' => ':attribute এইগুলোর দিয়ে শেষ হতে হবে: :values।',
    'enum' => 'নির্বাচিত :attribute সঠিক নয়।',
    'exists' => 'নির্বাচিত :attribute সঠিক নয়।',
    'extensions' => ':attribute-এর এক্সটেনশন :values এর মধ্যে হতে হবে।',
    'file' => ':attribute একটি ফাইল হতে হবে।',
    'filled' => ':attribute-এ মান থাকতে হবে।',
    'gt' => [
        'array' => ':attribute-এ :value টির বেশি আইটেম থাকতে হবে।',
        'file' => ':attribute অবশ্যই :value কিলোবাইটের বেশি হতে হবে।',
        'numeric' => ':attribute অবশ্যই :value এর বেশি হতে হবে।',
        'string' => ':attribute অবশ্যই :value অক্ষরের বেশি হতে হবে।',
    ],
    'gte' => [
        'array' => ':attribute-এ কমপক্ষে :value টি আইটেম থাকতে হবে।',
        'file' => ':attribute অবশ্যই :value কিলোবাইটের বেশি বা সমান হতে হবে।',
        'numeric' => ':attribute অবশ্যই :value এর বেশি বা সমান হতে হবে।',
        'string' => ':attribute অবশ্যই :value অক্ষরের বেশি বা সমান হতে হবে।',
    ],
    'hex_color' => ':attribute একটি সঠিক হেক্সাডেসিমাল রঙ হতে হবে।',
    'image' => ':attribute একটি ছবি হতে হবে।',
    'in' => 'নির্বাচিত :attribute সঠিক নয়।',
    'in_array' => ':attribute অবশ্যই :other-এ উপস্থিত থাকতে হবে।',
    'in_array_keys' => ':attribute-এ এই কীগুলোর মধ্যে কমপক্ষে একটি থাকতে হবে: :values।',
    'integer' => ':attribute একটি পূর্ণসংখ্যা হতে হবে।',
    'ip' => ':attribute একটি সঠিক IP ঠিকানা হতে হবে।',
    'ipv4' => ':attribute একটি সঠিক IPv4 ঠিকানা হতে হবে।',
    'ipv6' => ':attribute একটি সঠিক IPv6 ঠিকানা হতে হবে।',
    'json' => ':attribute একটি সঠিক JSON স্ট্রিং হতে হবে।',
    'list' => ':attribute একটি তালিকা হতে হবে।',
    'lowercase' => ':attribute ছোট হাতের অক্ষরে হতে হবে।',
    'lt' => [
        'array' => ':attribute-এ :value টির কম আইটেম থাকতে হবে।',
        'file' => ':attribute অবশ্যই :value কিলোবাইটের কম হতে হবে।',
        'numeric' => ':attribute অবশ্যই :value এর কম হতে হবে।',
        'string' => ':attribute অবশ্যই :value অক্ষরের কম হতে হবে।',
    ],
    'lte' => [
        'array' => ':attribute-এ :value টির বেশি আইটেম থাকতে পারবে না।',
        'file' => ':attribute অবশ্যই :value কিলোবাইটের কম বা সমান হতে হবে।',
        'numeric' => ':attribute অবশ্যই :value এর কম বা সমান হতে হবে।',
        'string' => ':attribute অবশ্যই :value অক্ষরের কম বা সমান হতে হবে।',
    ],
    'mac_address' => ':attribute একটি সঠিক MAC ঠিকানা হতে হবে।',
    'max' => [
        'array' => ':attribute-এ :max টির বেশি আইটেম থাকতে পারবে না।',
        'file' => ':attribute :max কিলোবাইটের বেশি হতে পারবে না।',
        'numeric' => ':attribute :max এর বেশি হতে পারবে না।',
        'string' => ':attribute :max অক্ষরের বেশি হতে পারবে না।',
    ],
    'max_digits' => ':attribute-এ :max এর বেশি সংখ্যা থাকতে পারবে না।',
    'mimes' => ':attribute অবশ্যই এই ধরনের ফাইল হতে হবে: :values।',
    'mimetypes' => ':attribute অবশ্যই এই ধরনের ফাইল হতে হবে: :values।',
    'min' => [
        'array' => ':attribute-এ কমপক্ষে :min টি আইটেম থাকতে হবে।',
        'file' => ':attribute কমপক্ষে :min কিলোবাইট হতে হবে।',
        'numeric' => ':attribute কমপক্ষে :min হতে হবে।',
        'string' => ':attribute কমপক্ষে :min অক্ষরের হতে হবে।',
    ],
    'min_digits' => ':attribute-এ কমপক্ষে :min সংখ্যা থাকতে হবে।',
    'missing' => ':attribute উপস্থিত থাকতে পারবে না।',
    'missing_if' => ':other = :value হলে :attribute উপস্থিত থাকতে পারবে না।',
    'missing_unless' => ':other :value না হলে :attribute উপস্থিত থাকতে পারবে না।',
    'missing_with' => ':values উপস্থিত থাকলে :attribute উপস্থিত থাকতে পারবে না।',
    'missing_with_all' => ':values উপস্থিত থাকলে :attribute উপস্থিত থাকতে পারবে না।',
    'multiple_of' => ':attribute অবশ্যই :value এর গুণিতক হতে হবে।',
    'not_in' => 'নির্বাচিত :attribute সঠিক নয়।',
    'not_regex' => ':attribute-এর ফরম্যাট সঠিক নয়।',
    'numeric' => ':attribute একটি সংখ্যা হতে হবে।',
    'password' => [
        'letters' => ':attribute-এ কমপক্ষে একটি অক্ষর থাকতে হবে।',
        'mixed' => ':attribute-এ কমপক্ষে একটি বড় ও একটি ছোট হাতের অক্ষর থাকতে হবে।',
        'numbers' => ':attribute-এ কমপক্ষে একটি সংখ্যা থাকতে হবে।',
        'symbols' => ':attribute-এ কমপক্ষে একটি চিহ্ন থাকতে হবে।',
        'uncompromised' => 'প্রদত্ত :attribute ডেটা ফাঁসে পাওয়া গেছে। অন্য :attribute নির্বাচন করুন।',
    ],
    'present' => ':attribute উপস্থিত থাকতে হবে।',
    'present_if' => ':other = :value হলে :attribute উপস্থিত থাকতে হবে।',
    'present_unless' => ':other :value না হলে :attribute উপস্থিত থাকতে হবে।',
    'present_with' => ':values উপস্থিত থাকলে :attribute উপস্থিত থাকতে হবে।',
    'present_with_all' => ':values উপস্থিত থাকলে :attribute উপস্থিত থাকতে হবে।',
    'prohibited' => ':attribute নিষিদ্ধ।',
    'prohibited_if' => ':other = :value হলে :attribute নিষিদ্ধ।',
    'prohibited_if_accepted' => ':other গৃহীত হলে :attribute নিষিদ্ধ।',
    'prohibited_if_declined' => ':other প্রত্যাখ্যাত হলে :attribute নিষিদ্ধ।',
    'prohibited_unless' => ':other :values-এ না থাকলে :attribute নিষিদ্ধ।',
    'prohibits' => ':attribute-এর কারণে :other উপস্থিত থাকতে পারবে না।',
    'regex' => ':attribute-এর ফরম্যাট সঠিক নয়।',
    'required' => ':attribute প্রয়োজন।',
    'required_array_keys' => ':attribute-এ এই এন্ট্রিগুলো থাকতে হবে: :values।',
    'required_if' => ':other = :value হলে :attribute প্রয়োজন।',
    'required_if_accepted' => ':other গৃহীত হলে :attribute প্রয়োজন।',
    'required_if_declined' => ':other প্রত্যাখ্যাত হলে :attribute প্রয়োজন।',
    'required_unless' => ':other :values-এ না থাকলে :attribute প্রয়োজন।',
    'required_with' => ':values উপস্থিত থাকলে :attribute প্রয়োজন।',
    'required_with_all' => ':values উপস্থিত থাকলে :attribute প্রয়োজন।',
    'required_without' => ':values উপস্থিত না থাকলে :attribute প্রয়োজন।',
    'required_without_all' => ':values কোনোটিই উপস্থিত না থাকলে :attribute প্রয়োজন।',
    'same' => ':attribute অবশ্যই :other-এর সাথে মিলতে হবে।',
    'size' => [
        'array' => ':attribute-এ :size টি আইটেম থাকতে হবে।',
        'file' => ':attribute :size কিলোবাইট হতে হবে।',
        'numeric' => ':attribute :size হতে হবে।',
        'string' => ':attribute :size অক্ষরের হতে হবে।',
    ],
    'starts_with' => ':attribute এইগুলোর দিয়ে শুরু হতে হবে: :values।',
    'string' => ':attribute একটি স্ট্রিং হতে হবে।',
    'timezone' => ':attribute একটি সঠিক টাইমজোন হতে হবে।',
    'unique' => ':attribute ইতিমধ্যে নেওয়া হয়েছে।',
    'uploaded' => ':attribute আপলোড করতে ব্যর্থ হয়েছে।',
    'uppercase' => ':attribute বড় হাতের অক্ষরে হতে হবে।',
    'url' => ':attribute একটি সঠিক URL হতে হবে।',
    'ulid' => ':attribute একটি সঠিক ULID হতে হবে।',
    'uuid' => ':attribute একটি সঠিক UUID হতে হবে।',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | attribute.rule এর জন্য কাস্টম বার্তা।
    |
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | HTML ফর্মের ফিল্ড নামের সাথে Bonjour লেবেল।
    |
    */

    'attributes' => [
        'name' => 'নাম',
        'name_en' => 'নাম (ইংরেজি)',
        'name_bn' => 'নাম (বাংলা)',
        'email' => 'ইমেইল',
        'phone' => 'ফোন নম্বর',
        'password' => 'পাসওয়ার্ড',
        'password_confirmation' => 'পাসওয়ার্ড নিশ্চিতকরণ',
        'current_password' => 'বর্তমান পাসওয়ার্ড',
        'code' => 'কোড',
        'identifier' => 'ইমেইল বা ফোন',
        'title' => 'শিরোনাম',
        'description' => 'বিবরণ',
        'amount' => 'পরিমাণ',
        'reason' => 'কারণ',
        'date' => 'তারিখ',
        'starts_on' => 'শুরুর তারিখ',
        'ends_on' => 'শেষের তারিখ',
        'status' => 'অবস্থা',
        'campus_id' => 'ক্যাম্পাস',
        'academic_year_id' => 'শিক্ষা বছর',
        'academic_term_id' => 'শিক্ষা টার্ম',
        'student_id' => 'শিক্ষার্থী',
        'invoice_id' => 'ইনভয়েস',
        'payment_id' => 'পেমেন্ট',
        'body' => 'বার্তা',
        'subject' => 'বিষয়',
        'file' => 'ফাইল',
        'image' => 'ছবি',
        'url' => 'URL',
        'address' => 'ঠিকানা',
        'city' => 'শহর',
        'district' => 'জেলা',
        'notes' => 'নোট',
    ],

];
