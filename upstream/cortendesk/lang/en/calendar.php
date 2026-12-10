<?php

/*
 * How a day is put into words. English keeps the date formats it always showed
 * (Locale::dateWords(), Locale::dayMonth() and Locale::format()), so these
 * lines are the English reading of what Persian writes, and what falls back
 * when Persian lacks a key. The months are those of the Jalali calendar.
 */
return [
    'date_words' => ':month :day, :year',
    'day_date_time' => ':date, :time',
    'day_month' => ':month :day',
    'month_1' => 'Farvardin',
    'month_2' => 'Ordibehesht',
    'month_3' => 'Khordad',
    'month_4' => 'Tir',
    'month_5' => 'Mordad',
    'month_6' => 'Shahrivar',
    'month_7' => 'Mehr',
    'month_8' => 'Aban',
    'month_9' => 'Azar',
    'month_10' => 'Dey',
    'month_11' => 'Bahman',
    'month_12' => 'Esfand',
];
