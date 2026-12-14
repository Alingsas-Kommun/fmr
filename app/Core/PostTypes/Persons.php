<?php

namespace App\Core\PostTypes;

use App\Models\Post;

use function App\Core\{arraySpliceAssoc};
use App\Http\Controllers\Admin\PersonController;
use Illuminate\Support\Facades\Blade;

class Persons
{
    /**
     * The base of the post type
     *
     * @var string
     */
    public static $base = 'person';

    /**
     * The singular of the post type
     *
     * @var string
     */
    public static $singular;

    /**
     * The plural of the post type
     *
     * @var string
     */
    public static $plural;

    /**
     * The icon of the post type
     *
     * @var string
     */
    public static $icon = 'core-admin/people';

    /**
     * The supports of the post type
     *
     * @var array
     */
    public static $supports = [
        'title',
        'thumbnail',
        'author',
    ];

    /**
     * The archive page of the post type
     *
     * @var bool
     */
    public static $archive_page = false;

    /**
     * The single page of the post type
     *
     * @var bool
     */
    public static $single_page = true;

    /**
     * The labels of the post type
     *
     * @var array
     */
    public static $labels = [];

    /**
     * Constructor. Set up the post type properties.
     *
     * @return void
     */
    public function __construct()
    {
        self::$singular = __('Person', 'fmr');
        self::$plural = __('Persons', 'fmr');
        self::$labels = self::getLabels();

        self::register();

        add_filter('manage_' . self::$base . '_posts_columns', [__CLASS__, 'addColumns']);
        add_action('manage_' . self::$base . '_posts_custom_column', [__CLASS__, 'addColumnData'], 10, 2);
        add_action('admin_head', [__CLASS__, 'personImageColumnWidth']);
        
        // Sortable columns
        add_filter('manage_edit-' . self::$base . '_sortable_columns', [__CLASS__, 'addSortableColumns']);
        
        // Party filter and sorting
        add_action('restrict_manage_posts', [__CLASS__, 'addPartyFilter']);
        add_action('pre_get_posts', [__CLASS__, 'filterByParty']);
        add_action('pre_get_posts', [__CLASS__, 'handleSorting']);
        
        // Thumbnail visibility toggle
        add_filter('admin_post_thumbnail_html', [__CLASS__, 'addThumbnailVisibilityToggle'], 10, 2);
        add_action('save_post', [__CLASS__, 'saveThumbnailVisibility']);
        
        // Disable months dropdown filter
        add_filter('disable_months_dropdown', [__CLASS__, 'disableMonthsDropdown'], 10, 2);
    }

    /**
     * Set labels
     *
     * @return array
     */
    public function getLabels()
    {
        return [
            'name'               => _x('Persons', 'Post type general name', 'fmr'),
            'singular_name'      => _x('Person', 'Post type singular name', 'fmr'),
            'menu_name'          => _x('Persons', 'Admin Menu text', 'fmr'),
            'name_admin_bar'     => _x('Person', 'Add New on Toolbar', 'fmr'),
            'add_new'            => __('Add new', 'fmr'),
            'add_new_item'       => __('Add new person', 'fmr'),
            'new_item'           => __('New person', 'fmr'),
            'edit_item'          => __('Edit person', 'fmr'),
            'view_item'          => __('View person', 'fmr'),
            'all_items'          => __('All persons', 'fmr'),
            'search_items'       => __('Search persons', 'fmr'),
            'parent_item_colon'  => __('Parent persons:', 'fmr'),
            'not_found'          => __('No persons found.', 'fmr'),
            'not_found_in_trash' => __('No persons found in Trash.', 'fmr'),
        ];
    }

    /**
     * Register the custom post type
     * 
     * @return void
     */
    public function register()
    {
        $args = [
            'labels'             => self::$labels,
            'public'             => true,
            'publicly_queryable' => self::$single_page,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => true,
            'rewrite'            => ['slug' => __('persons', 'fmr')],
            'capability_type'    => 'post',
            'has_archive'        => self::$archive_page,
            'hierarchical'       => false,
            'menu_position'      => 10,
            'supports'           => self::$supports,
            'menu_icon'          => self::$icon,
        ];

        register_post_type(self::$base, $args);
    }

    /**
     * Add columns to the post type
     *
     * @param array $columns
     * @return array
     */
    public static function addColumns($columns)
    {
        unset($columns['date']);
        unset($columns['author']);
        
        if (isset($columns['title'])) {
            $columns['title'] = __('Name', 'fmr');
        }

        $columns_to_add = [];
        $columns_to_add[] = [
            'slug' => 'person-image',
            'title' => '',
            'priority' => 1,
        ];
        $columns_to_add[] = [
            'slug' => 'person-party',
            'title' => __('Party', 'fmr'),
            'priority' => 3,
        ];
        $columns_to_add[] = [
            'slug' => 'person-group-leader',
            'title' => __('Group Leader', 'fmr'),
            'priority' => 6,
        ];
        $columns_to_add[] = [
            'slug' => 'person-status',
            'title' => __('Status', 'fmr'),
            'priority' => 7,
        ];

        foreach ($columns_to_add as $col) {
            arraySpliceAssoc($columns, $col['priority'], 0, [$col['slug'] => $col['title']]);
        }

        return $columns;
    }

    /**
     * Add column data to the post type
     *
     * @param string $column
     * @param int $post_id
     * @return void
     */
    public static function addColumnData($column, $post_id)
    {
        switch ($column) {
            case 'person-image':
                $attachment_id = get_post_thumbnail_id($post_id);
                $link = get_edit_post_link($post_id);

                if ($attachment_id) {
                    $image_html = wp_get_attachment_image($attachment_id, 'thumbnail');
                    echo Blade::render(
                        '<a href="{!! $link !!}">{!! $image_html !!}</a>',
                        [
                            'link' => $link,
                            'image_html' => $image_html
                        ]
                    );
                } else {
                    echo Blade::render(
                        '<a href="{!! $link !!}">
                            <div class="person-image-fallback">
                                {!! $icon !!}
                            </div>
                        </a>',
                        [
                            'link' => $link,
                            'icon' => wp_get_icon('core-admin/people', ['size' => 24]),
                        ]
                    );
                }

                break;
            case 'person-party':
                $partyId = get_meta_field($post_id, 'person_party');
                $partyTitle = get_the_title($partyId);
                $partyLink = get_edit_post_link($partyId);

                if ($partyTitle) {
                    echo Blade::render(
                        '<a href="{!! $link !!}">{!! $title !!}</a>',
                        [
                            'link' => $partyLink,
                            'title' => $partyTitle
                        ]
                    );
                } else {
                    echo '-';
                }

                break;
            case 'person-group-leader':
                $group_leader = get_meta_field($post_id, 'person_group_leader');
                echo $group_leader ? __('Yes', 'fmr') : __('No', 'fmr');

                break;
            case 'person-status':
                $personController = app(PersonController::class);
                $status = $personController->isActive($post_id);
                echo $status ? __('Active', 'fmr') : __('Inactive', 'fmr');

                break;
        }
    }

    /**
     * Set the width of the person image column
     *
     * @return void
     */
    public static function personImageColumnWidth()
    {
        echo '<style type="text/css">';
        echo 'td.person-image, th#person-image {width: 50px;}';
        echo 'td.person-image img { max-width: 50px !important; width: 50px !important; height: auto !important; } td.person-image img { border-radius: 50rem !important; aspect-ratio: 1/1 !important; object-fit: cover !important; }';
        echo '.person-image-fallback { width: 50px; height: 50px; border-radius: 50rem; background-color: #e5e5e5; display: flex; align-items: center; justify-content: center; } .person-image-fallback svg { width: 24px; height: 24px; color: var(--wp-admin-color-primary, #0073aa); }';
        echo '</style>';
    }

    /**
     * Add party filter dropdown to the persons admin list
     * 
     * @return void
     */
    public static function addPartyFilter()
    {
        global $typenow;
        
        if ($typenow === self::$base) {
            $parties = Post::parties()
                        ->published()
                        ->orderBy('post_title')
                        ->get();
            
            if (!empty($parties)) {
                $selected = isset($_GET['person_party']) ? $_GET['person_party'] : '';
                
                $options = ['' => __('All parties', 'fmr')];
                foreach ($parties as $party) {
                    $options[$party->ID] = $party->post_title;
                }
                
                echo Blade::render(
                    '<x-admin.select-field :full-width="false" id="person_party" name="person_party" :value="$selected" :optional="true" :options="$options" />',
                    [
                        'selected' => $selected,
                        'options' => $options
                    ]
                );
            }
        }
    }

    /**
     * Add sortable columns to the post type
     *
     * @param array $columns
     * @return array
     */
    public static function addSortableColumns($columns)
    {
        $columns['person-party'] = 'person-party';
        $columns['person-group-leader'] = 'person-group-leader';
        $columns['person-status'] = 'person-status';
        
        return $columns;
    }

    /**
     * Filter persons by party
     *
     * @param \WP_Query $query
     * @return void
     */
    public static function filterByParty($query)
    {
        global $pagenow, $typenow;
        
        if ($pagenow === 'edit.php' && $typenow === self::$base && isset($_GET['person_party']) && !empty($_GET['person_party'])) {
            $party_id = intval($_GET['person_party']);
            
            $meta_query = $query->get('meta_query') ?: [];
            
            $meta_query[] = [
                'key' => 'person_party',
                'value' => $party_id,
                'compare' => '='
            ];

            $query->set('meta_query', $meta_query);
        }
    }

    /**
     * Handle sorting for custom columns
     *
     * @param \WP_Query $query
     * @return void
     */
    public static function handleSorting($query)
    {
        global $pagenow, $typenow;
        
        if ($pagenow !== 'edit.php' || $typenow !== self::$base || !is_admin()) {
            return;
        }
        
        $orderby = $query->get('orderby');
        
        if (!$orderby) {
            return;
        }
        
        switch ($orderby) {
            case 'person-party':
                // Sort by party title - join with posts table
                $query->set('meta_key', 'person_party');
                
                // Use posts_clauses for better control
                add_filter('posts_clauses', [__CLASS__, 'sortByPartyTitle'], 10, 2);
                break;
                
            case 'person-group-leader':
                $query->set('meta_key', 'person_group_leader');
                $query->set('orderby', 'meta_value');
                break;
                
            case 'person-status':
                $query->set('meta_key', 'person_active');
                $query->set('orderby', 'meta_value');
                break;
        }
    }

    /**
     * Modify SQL clauses to sort by party title
     *
     * @param array $clauses
     * @param \WP_Query $query
     * @return array
     */
    public static function sortByPartyTitle($clauses, $query)
    {
        global $wpdb;
        
        // Only apply to our person post type queries
        if ($query->get('post_type') !== self::$base) {
            remove_filter('posts_clauses', [__CLASS__, 'sortByPartyTitle'], 10);
            
            return $clauses;
        }
        
        // WordPress creates a join to postmeta when meta_key is set
        // We need to find the postmeta table reference in the existing join
        // Typically it's just {$wpdb->postmeta} but we'll use a more robust approach
        $postmeta_alias = $wpdb->postmeta;
        
        // Add join to party posts table using the postmeta meta_value
        $clauses['join'] .= " LEFT JOIN {$wpdb->posts} AS party_posts_sort ON party_posts_sort.ID = CAST({$postmeta_alias}.meta_value AS UNSIGNED) AND party_posts_sort.post_type = 'party'";
        
        // Set orderby to party title, with fallback to person title
        $order = isset($_GET['order']) && strtoupper($_GET['order']) === 'ASC' ? 'ASC' : 'DESC';
        $clauses['orderby'] = "party_posts_sort.post_title {$order}, {$wpdb->posts}.post_title {$order}";
        
        // Remove filter after use to prevent affecting other queries
        remove_filter('posts_clauses', [__CLASS__, 'sortByPartyTitle'], 10);
        
        return $clauses;
    }

    /**
     * Add thumbnail visibility toggle to the featured image meta box
     *
     * @param string $content
     * @param int $post_id
     * @return string
     */
    public static function addThumbnailVisibilityToggle($content, $post_id)
    {
        if (get_post_type($post_id) !== self::$base) {
            return $content;
        }

        $visibility_value = get_post_meta($post_id, '_thumbnail_id_visibility', true);
        $is_visible = $visibility_value === '' ? true : (bool) $visibility_value;

        $visibility_toggle = view('admin.partials.thumbnail-visibility-toggle', [
            'is_visible' => $is_visible,
            'post_id' => $post_id,
            'size' => 'lg'
        ])->render();
        
        $content .= $visibility_toggle;

        return $content;
    }

    /**
     * Save thumbnail visibility meta
     *
     * @param int $post_id
     * @return void
     */
    public static function saveThumbnailVisibility($post_id)
    {
        if (get_post_type($post_id) !== self::$base) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        $visibility = isset($_POST['_thumbnail_id_visibility']) && $_POST['_thumbnail_id_visibility'] == '1' ? 1 : 0;
        update_post_meta($post_id, '_thumbnail_id_visibility', $visibility);
    }

    /**
     * Disable months dropdown filter for this post type
     *
     * @param bool $disable
     * @param string $post_type
     * @return bool
     */
    public static function disableMonthsDropdown($disable, $post_type)
    {
        if ($post_type === self::$base) {
            return true;
        }
        
        return $disable;
    }
}