<?php

declare(strict_types=1);

return [
    'accepted' => ':Attribute phải được chấp nhận.',
    'boolean' => ':Attribute phải là đúng hoặc sai.',
    'confirmed' => 'Xác nhận :attribute không khớp.',
    'current_password' => 'Mật khẩu hiện tại không chính xác.',
    'date' => ':Attribute không phải là ngày hợp lệ.',
    'email' => ':Attribute phải là địa chỉ email hợp lệ.',
    'enum' => 'Giá trị :attribute đã chọn không hợp lệ.',
    'exists' => 'Giá trị :attribute đã chọn không tồn tại.',
    'file' => ':Attribute phải là một tệp tin.',
    'gt' => [
        'numeric' => ':Attribute phải lớn hơn :value.',
    ],
    'in' => 'Giá trị :attribute đã chọn không hợp lệ.',
    'integer' => ':Attribute phải là số nguyên.',
    'max' => [
        'file' => ':Attribute không được vượt quá :max KB.',
        'numeric' => ':Attribute không được lớn hơn :max.',
        'string' => ':Attribute không được vượt quá :max ký tự.',
    ],
    'mimes' => ':Attribute phải là tệp thuộc định dạng: :values.',
    'min' => [
        'file' => ':Attribute phải có dung lượng tối thiểu :min KB.',
        'numeric' => ':Attribute phải tối thiểu là :min.',
        'string' => ':Attribute phải có ít nhất :min ký tự.',
    ],
    'numeric' => ':Attribute phải là một số.',
    'password' => [
        'letters' => ':Attribute phải chứa ít nhất một chữ cái.',
        'mixed' => ':Attribute phải chứa ít nhất một chữ hoa và một chữ thường.',
        'numbers' => ':Attribute phải chứa ít nhất một chữ số.',
        'symbols' => ':Attribute phải chứa ít nhất một ký tự đặc biệt.',
        'uncompromised' => ':Attribute đã xuất hiện trong dữ liệu rò rỉ. Vui lòng chọn :attribute khác an toàn hơn.',
    ],
    'required' => 'Vui lòng nhập :attribute.',
    'string' => ':Attribute phải là chuỗi ký tự.',
    'unique' => ':Attribute đã được sử dụng trong hệ thống.',

    'attributes' => [
        'name' => 'tên hiển thị',
        'email' => 'email đăng nhập',
        'password' => 'mật khẩu',
        'new_password' => 'mật khẩu mới',
        'current_password' => 'mật khẩu hiện tại',
        'title' => 'tiêu đề',
        'amount' => 'số tiền',
        'amount_minor' => 'số tiền',
        'target_amount' => 'số tiền mục tiêu',
        'effective_date' => 'ngày giao dịch',
        'occurred_date' => 'ngày phát sinh',
        'due_date' => 'ngày đến hạn',
        'financial_account_id' => 'tài khoản tài chính',
        'source_account_id' => 'tài khoản nguồn',
        'destination_account_id' => 'tài khoản đích',
        'category_id' => 'danh mục',
        'file' => 'tệp chứng từ',
        'csv_file' => 'tệp CSV',
    ],
];
