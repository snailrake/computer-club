<?php

declare(strict_types=1);

return [
    'required' => 'Заполните поле «:attribute».',
    'required_with' => 'Заполните поле «:attribute» вместе с полем «:values».',
    'required_without' => 'Укажите поле «:attribute» или «:values».',
    'prohibits' => 'Нельзя одновременно указывать поля «:attribute» и «:other».',
    'string' => 'Поле «:attribute» должно быть строкой.',
    'email' => 'Укажите корректный email.',
    'integer' => 'Поле «:attribute» должно быть целым числом.',
    'boolean' => 'Укажите допустимое значение поля «:attribute».',
    'confirmed' => 'Подтверждение поля «:attribute» не совпадает.',
    'in' => 'Недопустимое значение поля «:attribute».',
    'min' => ['string' => 'Поле «:attribute» должно содержать не менее :min символов.', 'numeric' => 'Поле «:attribute» должно быть не меньше :min.'],
    'max' => ['string' => 'Поле «:attribute» не должно превышать :max символов.', 'numeric' => 'Поле «:attribute» не должно превышать :max.'],
    'date_format' => 'Укажите корректные дату и время в поле «:attribute».',
    'after' => 'Поле «:attribute» должно быть позже :date.',
    'exists' => 'Выбранное значение поля «:attribute» не существует или недоступно.',
    'unique' => 'Такое значение поля «:attribute» уже используется.',
    'prohibited' => 'Поле «:attribute» нельзя передавать в этой форме.',
    'custom' => [
        'ends_at' => ['after' => 'Окончание должно быть позже начала брони.'],
    ],
    'attributes' => [
        'name' => 'Название / имя', 'description' => 'Описание', 'email' => 'Email', 'password' => 'Пароль',
        'computer_id' => 'Компьютер', 'hall_id' => 'Зал', 'resource' => 'Услуга', 'starts_at' => 'Начало',
        'ends_at' => 'Окончание', 'user_id' => 'Владелец', 'role' => 'Роль', 'status' => 'Статус',
        'review_note' => 'Комментарий к брони', 'manager_note' => 'Комментарий менеджера', 'is_vip' => 'Категория VIP',
        'is_active' => 'Приём броней', 'hourly_rate' => 'Цена за час', 'capacity' => 'Вместимость', 'type' => 'Вид услуги',
        'state' => 'Состояние', 'vip' => 'Категория', 'sort' => 'Сортировка', 'available' => 'Доступность',
    ],
];
