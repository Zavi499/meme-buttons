<?php
/**
 * Sound Buttons Taxonomies
 *
 * Registers the sound_category and sound_tags taxonomies
 */

class SoundButtons_Taxonomy {
    
    public function __construct() {
        add_action('init', array($this, 'register_taxonomies'));
    }
    
    /**
     * Register custom taxonomies
     */
    public function register_taxonomies() {
        // Register sound_category taxonomy
        $category_labels = array(
            'name'                       => 'Sound Categories',
            'singular_name'              => 'Sound Category',
            'menu_name'                  => 'Categories',
            'all_items'                  => 'All Categories',
            'parent_item'                => 'Parent Category',
            'parent_item_colon'          => 'Parent Category:',
            'new_item_name'              => 'New Category Name',
            'add_new_item'               => 'Add New Category',
            'edit_item'                  => 'Edit Category',
            'update_item'                => 'Update Category',
            'view_item'                  => 'View Category',
            'separate_items_with_commas' => 'Separate categories with commas',
            'add_or_remove_items'        => 'Add or remove categories',
            'choose_from_most_used'      => 'Choose from the most used categories',
            'popular_items'              => 'Popular Categories',
            'search_items'               => 'Search Categories',
            'not_found'                  => 'Not Found',
            'no_terms'                   => 'No categories',
            'items_list'                 => 'Categories list',
            'items_list_navigation'      => 'Categories list navigation',
        );
        
        $category_args = array(
            'labels'            => $category_labels,
            'hierarchical'      => true,
            'public'            => true,
            'show_ui'           => true,
            'show_admin_column' => true,
            'show_in_nav_menus' => true,
            'show_tagcloud'     => false,
            'show_in_rest'      => true,
            'query_var'         => 'sound_category',
            'rewrite'           => array('slug' => 'sound-category'),
        );
        
        register_taxonomy('sound_category', array('sound_button'), $category_args);
        
        // Register sound_tags taxonomy
        $tag_labels = array(
            'name'                       => 'Sound Tags',
            'singular_name'              => 'Sound Tag',
            'menu_name'                  => 'Tags',
            'all_items'                  => 'All Tags',
            'edit_item'                  => 'Edit Tag',
            'view_item'                  => 'View Tag',
            'update_item'                => 'Update Tag',
            'add_new_item'               => 'Add New Tag',
            'new_item_name'              => 'New Tag Name',
            'parent_item'                => 'Parent Tag',
            'parent_item_colon'          => 'Parent Tag:',
            'search_items'               => 'Search Tags',
            'popular_items'              => 'Popular Tags',
            'separate_items_with_commas' => 'Separate tags with commas',
            'add_or_remove_items'        => 'Add or remove tags',
            'choose_from_most_used'      => 'Choose from the most used tags',
            'not_found'                  => 'No tags found.',
            'no_terms'                   => 'No tags',
            'items_list'                 => 'Tags list',
            'items_list_navigation'      => 'Tags list navigation',
        );
        
        $tag_args = array(
            'labels'            => $tag_labels,
            'hierarchical'      => false,
            'public'            => true,
            'show_ui'           => true,
            'show_admin_column' => true,
            'show_in_nav_menus' => true,
            'show_tagcloud'     => true,
            'show_in_rest'      => true,
            'query_var'         => 'sound_tags',
            'rewrite'           => array('slug' => 'sound-tag'),
        );
        
        register_taxonomy('sound_tags', array('sound_button'), $tag_args);
        
        // Add default categories if they don't exist
        $this->add_default_categories();
    }
    
    /**
     * Add default categories
     */
    private function add_default_categories() {
        $default_categories = array(
            'Memes',
            'Movies', 
            'Reactions',
            'Sound Effects',
            'Voice Record',
            'Creativity',
            'Anime',
            'Games'
        );
        
        foreach ($default_categories as $category_name) {
            if (!term_exists($category_name, 'sound_category')) {
                wp_insert_term($category_name, 'sound_category');
            }
        }
    }
}