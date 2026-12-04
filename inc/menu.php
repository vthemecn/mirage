<?php
/**
 * Copyright (c) vtheme.cn
 *
 * @author vthemecn <mail@vtheme.cn>
 * @link https://vtheme.cn
 */

if (!defined('ABSPATH')) exit;

/**
 * 自定义菜单
 */
class MyMenu extends Walker_Nav_Menu
{
    public $tree_type = array('post_type', 'taxonomy', 'custom');

    public $db_fields = array(
        'parent' => 'menu_item_parent',
        'id'     => 'db_id',
    );

    // 菜单标题HTML白名单：仅允许 i / span
    protected function get_title_kses_rules()
    {
        return [
            'i'    => [
                'class' => [],
                'style' => [],
            ],
            'span' => [
                'class' => [],
                'style' => [],
            ],
        ];
    }


    public function start_lvl(&$output, $depth = 0, $args = array())
    {
        $indent = str_repeat("\t", $depth);
        $output .= "\n$indent<ul class=\"child-menu\">\n";
    }

    public function end_lvl(&$output, $depth = 0, $args = null)
    {
        $t = "\t";
        $n = "\n";
        $indent  = str_repeat($t, $depth);
        $output .= $indent . "</ul>{$n}";
    }


    public function start_el(&$output, $data_object, $depth = 0, $args = null, $current_object_id = 0)
    {
        $menu_item = $data_object;

        $t = "\t";
        $n = "\n";

        $indent = ($depth) ? str_repeat($t, $depth) : '';

        // li 标签类名
        $classes = empty($menu_item->classes) ? array() : (array) $menu_item->classes;

        // a 标签属性 + 白名单加固
        $atts['href'] = !empty($menu_item->url) ? $menu_item->url : '';
        $atts = apply_filters('nav_menu_link_attributes', $atts, $menu_item, $args, $depth);
        $attributes = '';
        $safe_attrs = ['href','target','rel','title','aria-label'];
        foreach ($atts as $attr => $value) {
            $attr_lower = strtolower($attr);
            if ( ! in_array($attr_lower, $safe_attrs, true) ) {
                continue;
            }
            if (is_scalar($value) && '' !== $value && false !== $value) {
                $value       = ('href' === $attr_lower) ? esc_url($value) : esc_attr($value);
                $attributes .= ' ' . $attr_lower . '="' . $value . '"';
            }
        }

        $class_names = implode(' ', apply_filters('nav_menu_css_class', array_filter($classes), $menu_item, $args, $depth));
        $class_names = $class_names ? ' class="' . esc_attr($class_names) . '"' : '';
        $output .= $indent . '<li' . $class_names . '>';

        $title = apply_filters('the_title', $menu_item->title, $menu_item->ID);
        // 白名单过滤，只放行 i / span
        $title = wp_kses($title, $this->get_title_kses_rules());

        $item_output  = $args->before;

        $item_output .= '<a' . $attributes . '>';
        $item_output .= $args->link_before . $title . $args->link_after;

        if ( $this->has_children ) {
            $item_output .= '<i class="fa-solid fa-chevron-down"></i></a>';
        } else {
            $item_output .= '</a>';
        }
        $item_output .= $args->after;

        $output .= apply_filters('walker_nav_menu_start_el', $item_output, $menu_item, $depth, $args);
    }


    public function end_el(&$output, $data_object, $depth = 0, $args = null)
    {
        if (isset($args->item_spacing) && 'discard' === $args->item_spacing) {
            $t = '';
            $n = '';
        } else {
            $t = "\t";
            $n = "\n";
        }
        $output .= "</li>{$n}";
    }

    public static function fallback($args)
    {
        extract($args);

        $fb_output = null;

        if ($container) {
            $fb_output = '<' . $container;

            if ($container_id) {
                $fb_output .= ' id="' . esc_attr($container_id) . '"';
            }

            if ($container_class) {
                $fb_output .= ' class="' . esc_attr($container_class) . '"';
            }

            $fb_output .= '>';
        }

        $fb_output .= '<ul';

        if ($menu_id) {
            $fb_output .= ' id="' . esc_attr($menu_id) . '"';
        }

        if ($menu_class) {
            $fb_output .= ' class="' . esc_attr($menu_class) . '"';
        }

        $fb_output .= '>';
        $fb_output .= '<li class="menu-item"><a href="' . esc_url(admin_url('nav-menus.php')) . '">' . esc_html__('Add menu', 'vt') . '</a></li>';
        $fb_output .= '</ul>';

        if ($container) {
            $fb_output .= '</' . $container . '>';
        }

        echo wp_kses($fb_output, array(
            'ul'   => array('id' => array(), 'class' => array()),
            'li'   => array('class' => array()),
            'a'    => array('href' => array(), 'class' => array(), 'target' => array(), 'rel' => array()),
            'span' => array('class' => array()),
            'i'    => array('class' => array()),
        ));
    }
}


/******************************************************************************
 * 侧边小工具使用的自定义菜单
 * 禁止HTML，标题直接esc_html
 */
class SideMenu extends Walker_Nav_Menu
{
    public $tree_type = array('post_type', 'taxonomy', 'custom');

    public $db_fields = array(
        'parent' => 'menu_item_parent',
        'id'     => 'db_id',
    );


    public function start_lvl(&$output, $depth = 0, $args = array())
    {
        $indent = str_repeat("\t", $depth);
        $output .= "\n$indent<ul class=\"side-child-menu\">\n";
    }

    public function end_lvl(&$output, $depth = 0, $args = null)
    {
        $t = "\t";
        $n = "\n";
        $indent  = str_repeat($t, $depth);
        $output .= $indent . "</ul>{$n}";
    }


    public function start_el(&$output, $data_object, $depth = 0, $args = null, $current_object_id = 0)
    {
        $menu_item = $data_object;

        $t = "\t";
        $n = "\n";

        $indent = ($depth) ? str_repeat($t, $depth) : '';

        $classes = empty($menu_item->classes) ? array() : (array) $menu_item->classes;

        // a属性 + 白名单
        $atts['href'] = !empty($menu_item->url) ? $menu_item->url : '';
        $atts = apply_filters('nav_menu_link_attributes', $atts, $menu_item, $args, $depth);
        $attributes = '';
        $safe_attrs = ['href','target','rel','title','aria-label'];
        foreach ($atts as $attr => $value) {
            $attr_lower = strtolower($attr);
            if ( ! in_array($attr_lower, $safe_attrs, true) ) {
                continue;
            }
            if (is_scalar($value) && '' !== $value && false !== $value) {
                $value       = ('href' === $attr_lower) ? esc_url($value) : esc_attr($value);
                $attributes .= ' ' . $attr_lower . '="' . $value . '"';
            }
        }

        $class_names = implode(' ', apply_filters('nav_menu_css_class', array_filter($classes), $menu_item, $args, $depth));
        $class_names = $class_names ? ' class="' . esc_attr($class_names) . '"' : '';
        $output .= $indent . '<li' . $class_names . '>';

        $title = apply_filters('the_title', $menu_item->title, $menu_item->ID);
        // 侧边菜单：直接esc_html，禁止任何HTML
        $title = esc_html($title);

        $item_output  = $args->before;

        $item_output .= '<a' . $attributes . '>';
        $item_output .= $args->link_before . $title . $args->link_after;


        // 仅当是分类菜单才读取数量
        if($depth == 1 && $menu_item->object === 'category'){
            $category = get_category($menu_item->object_id);
            if ($category && !is_wp_error($category)) {
                $item_output .= '(' . esc_html( (string)$category->count ) . ')';
            }
        }

        if ( $this->has_children ) {
            $item_output .= '<i class="fa-solid fa-chevron-up arrow"></i></a>';
        } else {
            $item_output .= '</a>';
        }
        $item_output .= $args->after;

        $output .= apply_filters('walker_nav_menu_start_el', $item_output, $menu_item, $depth, $args);
    }


    public function end_el(&$output, $data_object, $depth = 0, $args = null)
    {
        if (isset($args->item_spacing) && 'discard' === $args->item_spacing) {
            $t = '';
            $n = '';
        } else {
            $t = "\t";
            $n = "\n";
        }
        $output .= "</li>{$n}";
    }

    public static function fallback($args)
    {
        extract($args);

        $fb_output = null;

        if ($container) {
            $fb_output = '<' . $container;

            if ($container_id) {
                $fb_output .= ' id="' . esc_attr($container_id) . '"';
            }

            if ($container_class) {
                $fb_output .= ' class="' . esc_attr($container_class) . '"';
            }

            $fb_output .= '>';
        }

        $fb_output .= '<ul';

        if ($menu_id) {
            $fb_output .= ' id="' . esc_attr($menu_id) . '"';
        }

        if ($menu_class) {
            $fb_output .= ' class="' . esc_attr($menu_class) . '"';
        }

        $fb_output .= '>';
        $fb_output .= '<li class="menu-item"><a href="' . esc_url(admin_url('nav-menus.php')) . '">' . esc_html__('Add menu', 'vt') . '</a></li>';
        $fb_output .= '</ul>';

        if ($container) {
            $fb_output .= '</' . $container . '>';
        }

        echo wp_kses($fb_output, array(
            'ul'   => array('id' => array(), 'class' => array()),
            'li'   => array('class' => array()),
            'a'    => array('href' => array(), 'class' => array(), 'target' => array(), 'rel' => array()),
            'span' => array('class' => array()),
            'i'    => array('class' => array()),
        ));
    }
}
