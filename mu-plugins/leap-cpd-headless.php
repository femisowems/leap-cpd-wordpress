<?php
/**
 * Plugin Name: LEAP CPD Hub — Headless Course Type
 * Description: Registers the Course post type and ACF field group exposed via WPGraphQL for the LEAP CPD Training Hub frontend. Portable across LocalWP import/export.
 */
add_action('init', function () {
    register_post_type('course', [
        'labels' => ['name' => 'Courses', 'singular_name' => 'Course'],
        'public' => true,
        'show_in_rest' => true,
        'show_in_graphql' => true,
        'graphql_single_name' => 'course',
        'graphql_plural_name' => 'courses',
        'supports' => ['title', 'editor', 'excerpt', 'thumbnail', 'revisions'],
        'menu_icon' => 'dashicons-welcome-learn-more',
        'has_archive' => true,
        'rewrite' => ['slug' => 'courses'],
    ]);
});
add_action('acf/init', function () {
    if (!function_exists('acf_add_local_field_group')) return;
    acf_add_local_field_group([
        'key' => 'group_course_fields',
        'title' => 'Course Fields',
        'show_in_graphql' => 1,
        'graphql_field_name' => 'courseFields',
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'course']]],
        'fields' => [
            ['key' => 'field_course_hours', 'label' => 'Hours', 'name' => 'hours', 'type' => 'number', 'step' => '0.5', 'show_in_graphql' => 1],
            ['key' => 'field_course_prof_hours', 'label' => 'Professionalism Hours', 'name' => 'professionalismHours', 'type' => 'number', 'step' => '0.5', 'show_in_graphql' => 1],
            ['key' => 'field_course_format', 'label' => 'Format', 'name' => 'format', 'type' => 'radio', 'return_format' => 'value', 'choices' => ['live' => 'Live', 'on-demand' => 'On-demand'], 'show_in_graphql' => 1],
            ['key' => 'field_course_date', 'label' => 'Date (display text)', 'name' => 'date', 'type' => 'text', 'show_in_graphql' => 1],
            ['key' => 'field_course_practice_area', 'label' => 'Practice Area', 'name' => 'practiceArea', 'type' => 'text', 'show_in_graphql' => 1],
            ['key' => 'field_course_flagship', 'label' => 'Flagship', 'name' => 'flagship', 'type' => 'true_false', 'show_in_graphql' => 1],
        ],
    ]);
});
