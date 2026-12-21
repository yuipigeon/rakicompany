<?php
// 英語版（Polylang）まわり
require_once get_theme_file_path( "inc/i18n.php" );
add_action('wp_enqueue_scripts', function () {
    $style_path = get_theme_file_path('css/style.css');
    wp_enqueue_style(
        'rakicompany-style',
        get_theme_file_uri('css/style.css'),
        [],
        file_exists($style_path) ? filemtime($style_path) : wp_get_theme()->get('Version')
    );
});


add_action('enqueue_block_editor_assets', function () {
    wp_dequeue_style('rakicompany-style');
});

// 幅 390px 以下の画面は、390px 幅に固定する。
// 読み込み後に切り替えると iPhone が倍率 1 のまま残して少しズームした状態で始まるので、
// <head> の viewport のすぐ後（最初の表示の前）で切り替える。
// 幅はピンチで変わらない画面の幅（screen）で測る。
add_action( 'wp_head', function () {
  ?>
<script>
(function () {
  var meta = document.querySelector('meta[name="viewport"]');
  if (!meta) return;
  function screenWidth() {
    var w = screen.width, h = screen.height;
    var landscape = window.matchMedia && window.matchMedia('(orientation: landscape)').matches;
    return landscape ? Math.max(w, h) : Math.min(w, h);
  }
  function apply() {
    var value = screenWidth() <= 390 ? 'width=390' : 'width=device-width, initial-scale=1';
    if (meta.getAttribute('content') !== value) meta.setAttribute('content', value);
  }
  apply();
  window.addEventListener('orientationchange', apply);
  window.addEventListener('resize', apply);
})();
</script>
  <?php
}, 1 );

// FV 1枚目の画像。preload と main.js の img で同じ値を使う（ずれると二重に読み込まれる）
function raki_fv_first_image() {
  $image_uri = get_theme_file_uri( '/assets/image' );
  return array(
    'src'    => $image_uri . '/1-2000.webp',
    'srcset' => $image_uri . '/1-1000.webp 1000w, ' . $image_uri . '/1-2000.webp 2000w',
    'sizes'  => '100vw',
  );
}

// 本文フォントと FV 画像の preload。viewport を切り替えるスクリプト（優先度 1）の後に出す
add_action( 'wp_head', function () {
  if ( is_front_page() ) {
    $fv = raki_fv_first_image();
    printf(
      '<link rel="preload" as="image" type="image/webp" href="%s" imagesrcset="%s" imagesizes="%s" fetchpriority="high">' . "\n",
      esc_url( $fv['src'] ),
      esc_attr( $fv['srcset'] ),
      esc_attr( $fv['sizes'] )
    );
  }
  printf(
    '<link rel="preload" as="font" type="font/woff2" href="%s" crossorigin>' . "\n",
    esc_url( get_theme_file_uri( 'assets/fonts/M_PLUS_1p/MPLUS1p-Regular.woff2' ) )
  );
}, 2 );

add_action( 'wp_enqueue_scripts', function() {
  $script_path = get_theme_file_path( '/assets/js/main.js' );
  wp_enqueue_script(
      'fix-nav-animation',
      get_theme_file_uri( '/assets/js/main.js' ),
      array(),
      file_exists( $script_path ) ? filemtime( $script_path ) : wp_get_theme()->get( 'Version' ),
      true
  );

  if ( is_front_page() ) {
    $image_uri = get_theme_file_uri( '/assets/image' );
    $first     = raki_fv_first_image();
    wp_localize_script( 'fix-nav-animation', 'rakiFv', array(
      'firstSrcset' => $first['srcset'],
      'firstSizes'  => $first['sizes'],
      'images'      => array(
        $first['src'],
        $image_uri . '/2.webp',
        $image_uri . '/3.webp',
        $image_uri . '/4.webp',
        $image_uri . '/5.webp',
      ),
    ) );
  }
} );

add_filter('body_class', function ($classes) {
    if (!is_admin()) {
        $classes[] = 'is-frontend';
    }
    return $classes;
});

// ファビコン / Apple Touch Icon（透明背景・Momo Signature の R／ダークモードは白）
remove_action( 'wp_head', 'wp_site_icon', 99 );
add_action( 'wp_head', function () {
  $icon = static function ( $relative, $sizes = '', $media = '' ) {
    $path = get_theme_file_path( $relative );
    if ( ! is_readable( $path ) ) {
      return;
    }
    $href = get_theme_file_uri( $relative ) . '?v=' . filemtime( $path );
    $attrs = ' rel="icon" href="' . esc_url( $href ) . '"';
    if ( $sizes !== '' ) {
      $attrs .= ' sizes="' . esc_attr( $sizes ) . '"';
    }
    if ( $media !== '' ) {
      $attrs .= ' media="' . esc_attr( $media ) . '"';
    }
    echo '<link' . $attrs . '>' . "\n";
  };

  $icon( 'assets/image/favicon-32.png', '32x32', '(prefers-color-scheme: light)' );
  $icon( 'assets/image/favicon-512.png', '192x192', '(prefers-color-scheme: light)' );
  $icon( 'assets/image/favicon-32-dark.png', '32x32', '(prefers-color-scheme: dark)' );
  $icon( 'assets/image/favicon-512-dark.png', '192x192', '(prefers-color-scheme: dark)' );
  // フォールバック（media未対応ブラウザ向け）
  $icon( 'assets/image/favicon-32.png', '32x32' );

  $apple_path = get_theme_file_path( 'assets/image/apple-touch-icon.png' );
  if ( is_readable( $apple_path ) ) {
    $apple = get_theme_file_uri( 'assets/image/apple-touch-icon.png' ) . '?v=' . filemtime( $apple_path );
    echo '<link rel="apple-touch-icon" href="' . esc_url( $apple ) . '">' . "\n";
  }
}, 2 );

// SEO SIMPLE PACK のデフォルト OGP 画像が未設定ならテーマの OGP を使う
add_filter( 'ssp_output_og_image', function ( $image ) {
  if ( ! empty( $image ) ) {
    return $image;
  }
  return get_theme_file_uri( 'assets/image/ogp-1200x630.png' );
} );

// アイキャッチ画像の表示位置（フォーカルポイント）：投稿編集画面のアイキャッチ欄で選ぶ
// 値は raki_thumb_focal に { x, y }（0〜1）で保存し、切り抜き表示（object-fit: cover）の中心にする
add_action( 'init', function () {
  foreach ( get_post_types_by_support( 'thumbnail' ) as $post_type ) {
    if ( strpos( $post_type, 'attachment' ) === 0 ) {
      continue;
    }
    // REST（ブロックエディター）で meta を読み書きするのに必要
    add_post_type_support( $post_type, 'custom-fields' );
    register_post_meta( $post_type, 'raki_thumb_focal', array(
      'type'          => 'object',
      'single'        => true,
      'auth_callback' => function ( $allowed, $meta_key, $post_id ) {
        return current_user_can( 'edit_post', $post_id );
      },
      'show_in_rest'  => array(
        'schema' => array(
          'type'                 => 'object',
          'properties'           => array(
            'x' => array( 'type' => 'number', 'minimum' => 0, 'maximum' => 1 ),
            'y' => array( 'type' => 'number', 'minimum' => 0, 'maximum' => 1 ),
          ),
          'additionalProperties' => false,
        ),
      ),
    ) );
  }
}, 20 );

add_action( 'enqueue_block_editor_assets', function () {
  $path = get_theme_file_path( 'assets/js/editor-thumb-focal.js' );
  wp_enqueue_script(
    'raki-editor-thumb-focal',
    get_theme_file_uri( 'assets/js/editor-thumb-focal.js' ),
    array( 'wp-components', 'wp-data', 'wp-element', 'wp-hooks', 'wp-editor', 'wp-core-data' ),
    file_exists( $path ) ? filemtime( $path ) : null,
    true
  );
} );

// 表示位置が中央以外なら、アイキャッチの img に object-position を付ける
function raki_thumb_object_position( $post_id ) {
  $focal = get_post_meta( $post_id, 'raki_thumb_focal', true );
  if ( ! is_array( $focal ) || ! isset( $focal['x'], $focal['y'] ) ) {
    return '';
  }
  $x = max( 0, min( 100, round( (float) $focal['x'] * 100 ) ) );
  $y = max( 0, min( 100, round( (float) $focal['y'] * 100 ) ) );
  if ( $x == 50 && $y == 50 ) {
    return '';
  }
  return sprintf( 'object-position:%s%% %s%%;', $x, $y );
}

add_filter( 'post_thumbnail_html', function ( $html, $post_id ) {
  $position = raki_thumb_object_position( $post_id );
  if ( $position === '' || $html === '' ) {
    return $html;
  }
  $tags = new WP_HTML_Tag_Processor( $html );
  if ( $tags->next_tag( 'img' ) ) {
    $style = rtrim( trim( (string) $tags->get_attribute( 'style' ) ), ';' );
    $tags->set_attribute( 'style', ( $style !== '' ? $style . ';' : '' ) . $position );
    $html = $tags->get_updated_html();
  }
  return $html;
}, 5, 2 );

// 固定ページでも抜粋欄を使えるようにする
add_post_type_support( 'page', 'excerpt' );

//アイキャッチ画像クリックで外部リンクへ（既にaがある場合は包まず href だけ差し替え）
function custom_post_thumbnail_external_link( $html, $post_id ) {
    $external_link = get_post_meta( $post_id, 'external_link', true );
    if ( ! $external_link || $html === '' ) {
      return $html;
    }

    if ( strpos( $html, '<a ' ) !== false ) {
      return preg_replace(
        '/(<a\s[^>]*href=["\'])[^"\']*(["\'])/',
        '$1' . esc_url( $external_link ) . '$2 target="_blank" rel="noopener noreferrer"',
        $html,
        1
      );
    }

    return '<a href="' . esc_url( $external_link ) . '" target="_blank" rel="noopener noreferrer">' . $html . '</a>';
  }
  add_filter( 'post_thumbnail_html', 'custom_post_thumbnail_external_link', 10, 2 );

// 外部リンクがある投稿は、一覧のタイトル・アイキャッチのリンク先を外部記事にする
add_filter( 'post_link', function ( $permalink, $post ) {
  if ( is_admin() || wp_is_json_request() ) {
    return $permalink;
  }
  $external_link = get_post_meta( $post->ID, 'external_link', true );
  return $external_link ? $external_link : $permalink;
}, 10, 2 );

add_filter( 'post_type_link', function ( $permalink, $post ) {
  if ( $post->post_type !== 'advertisement' || is_admin() || wp_is_json_request() ) {
    return $permalink;
  }
  $external_link = get_post_meta( $post->ID, 'external_link', true );
  return $external_link ? $external_link : $permalink;
}, 10, 2 );

add_filter( 'render_block', function ( $html, $block ) {
  if ( ! in_array( $block['blockName'], array( 'core/post-title', 'core/post-featured-image', 'core/latest-posts' ), true ) ) {
    return $html;
  }
  $tags = new WP_HTML_Tag_Processor( $html );
  while ( $tags->next_tag( 'a' ) ) {
    $href = (string) $tags->get_attribute( 'href' );
    if ( preg_match( '#^https?://#', $href ) && strpos( $href, home_url() ) !== 0 ) {
      $tags->set_attribute( 'target', '_blank' );
      $tags->set_attribute( 'rel', 'noopener noreferrer' );
    }
  }
  return $tags->get_updated_html();
}, 10, 2 );

// Online contents（All＝投稿ページ /online-contents/ ・カテゴリ）：投稿日新しい順・1ページ20件
// ?oc=カテゴリスラッグで All 内をカテゴリ絞り込み
// 投稿ページは「設定 → 表示設定 → 投稿ページ」で固定ページ online-contents を指定する
add_filter( 'query_vars', function ( $vars ) {
  $vars[] = 'oc';
  return $vars;
} );

// Online contents All の URL（投稿ページが未設定ならトップ）
function raki_online_contents_url() {
  $page_id = (int) get_option( 'page_for_posts' );
  return $page_id ? get_permalink( $page_id ) : home_url( '/' );
}

add_action( 'pre_get_posts', function ( $query ) {
  if ( is_admin() || ! $query->is_main_query() ) {
    return;
  }

  $is_online_all = $query->is_home();
  $is_online_cat = $query->is_category();
  if ( ! $is_online_all && ! $is_online_cat ) {
    return;
  }

  $query->set( 'post_type', 'post' );
  $query->set( 'posts_per_page', 20 );
  $query->set( 'orderby', 'date' );
  $query->set( 'order', 'DESC' );

  if ( $is_online_all ) {
    // 著者アーカイブだった頃と同じく「先頭に固定」の投稿を先頭に足さない（絞り込み時に別カテゴリーが混ざるため）
    $query->set( 'ignore_sticky_posts', true );
    $online_cat = sanitize_title( (string) $query->get( 'oc' ) );
    if ( $online_cat ) {
      $query->set( 'category_name', $online_cat );
    }
  }
} );

// 投稿ページはテーマの block-templates/home-online-contents.html で表示する
// （サイトエディターに中身が空の「ブログホーム」テンプレートが残っていても、そちらを使わない）
add_filter( 'home_template_hierarchy', function ( $templates ) {
  array_unshift( $templates, 'home-online-contents' );
  return $templates;
} );

// 旧 URL（著者アーカイブ /author/{ユーザー名}/）は Online contents へ 301 転送する
// ログイン名が URL に出ないよう、著者アーカイブ自体は使わない
add_action( 'template_redirect', function () {
  if ( ! is_author() ) {
    return;
  }
  $url   = raki_online_contents_url();
  $paged = (int) get_query_var( 'paged' );
  if ( $paged > 1 ) {
    $url = user_trailingslashit( trailingslashit( $url ) . 'page/' . $paged );
  }
  $online_cat = sanitize_title( (string) get_query_var( 'oc' ) );
  if ( $online_cat ) {
    $url = add_query_arg( 'oc', $online_cat, $url );
  }
  wp_safe_redirect( $url, 301 );
  exit;
} );

// トップページの旧スラッグ（/sample-page/）はトップへ 301 転送する（固定ページは旧スラッグの転送が自動で付かないため）
add_action( 'template_redirect', function () {
  if ( is_404() && preg_match( '#^/sample-page(/|$)#', (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ) ) ) {
    wp_safe_redirect( home_url( '/' ), 301 );
    exit;
  }
} );

// ナビ・ボタン・本文に残っている旧 URL（/author/{ユーザー名}/）のリンクは、表示時に Online contents の URL にする
// （サイトエディターのナビゲーションはリンクを編集しにくいため、データはそのままで差し替える）
add_filter( 'render_block', function ( $html, $block ) {
  if ( is_admin() || ! get_option( 'page_for_posts' ) || strpos( $html, '/author/' ) === false ) {
    return $html;
  }
  if ( ! in_array( $block['blockName'], array( 'core/navigation-link', 'core/navigation-submenu', 'core/button', 'core/paragraph' ), true ) ) {
    return $html;
  }
  $home = preg_quote( untrailingslashit( home_url() ), '#' );
  return preg_replace(
    '#href="(?:' . $home . ')?/author/[^/"?]+/?"#',
    'href="' . esc_url( raki_online_contents_url() ) . '"',
    $html
  );
}, 10, 2 );

// ナビゲーションのリンクを「外観 → メニュー」で編集できるようにする
// 位置「ヘッダーナビ」にメニューを割り当てると、ヘッダー・フッターのナビゲーションブロックはそのメニューの項目で表示する
// （ブロックの色・サブメニュー・スマホのメニューはそのまま。未割り当てならサイトエディターのナビゲーションを使う）
add_action( 'after_setup_theme', function () {
  register_nav_menus( array( 'header' => 'ヘッダーナビ（ヘッダー・フッター共通）' ) );
} );

// メニュー項目 → ナビゲーションのブロック（サブメニューのある項目は navigation-submenu）
function raki_menu_items_to_blocks( $items, $by_parent ) {
  $blocks = array();
  foreach ( $items as $item ) {
    $children   = $by_parent[ $item->ID ] ?? array();
    $is_submenu = ! empty( $children );
    $attrs      = array(
      'label'         => $item->title,
      'url'           => $item->url,
      'kind'          => 'custom',
      'type'          => 'custom',
      'opensInNewTab' => $item->target === '_blank',
    );
    $classes = array_filter( (array) $item->classes );
    if ( $classes ) {
      $attrs['className'] = implode( ' ', $classes );
    }
    if ( $is_submenu ) {
      $attrs['style'] = array( 'typography' => array( 'fontSize' => '1rem' ) );
    }
    $inner    = $is_submenu ? raki_menu_items_to_blocks( $children, $by_parent ) : array();
    $blocks[] = array(
      'blockName'    => $is_submenu ? 'core/navigation-submenu' : 'core/navigation-link',
      'attrs'        => $attrs,
      'innerBlocks'  => $inner,
      'innerHTML'    => '',
      'innerContent' => array_fill( 0, count( $inner ), null ),
    );
  }
  return $blocks;
}

add_filter( 'block_core_navigation_render_inner_blocks', function ( $inner_blocks ) {
  $locations = get_nav_menu_locations();
  if ( empty( $locations['header'] ) ) {
    return $inner_blocks;
  }
  $items = wp_get_nav_menu_items( $locations['header'], array( 'update_post_term_cache' => false ) );
  if ( ! $items ) {
    return $inner_blocks;
  }
  $by_parent = array();
  foreach ( $items as $item ) {
    $by_parent[ (int) $item->menu_item_parent ][] = $item;
  }
  // ナビゲーションブロックから受け取る文脈（色・サブメニューの開き方など）を引き継ぐ
  $context = ( function () {
    return $this->available_context;
  } )->call( $inner_blocks );
  return new WP_Block_List( raki_menu_items_to_blocks( $by_parent[0] ?? array(), $by_parent ), $context );
} );

// 「外観 → メニュー」を初めて開いたとき、ヘッダーナビが未割り当てなら、今のナビゲーションの中身でメニューを作って割り当てる（1 回だけ）
add_action( 'load-nav-menus.php', function () {
  if ( has_nav_menu( 'header' ) || get_option( 'raki_header_menu_seeded' ) || ! current_user_can( 'edit_theme_options' ) ) {
    return;
  }
  $navigation = get_posts( array( 'post_type' => 'wp_navigation', 'post_status' => 'publish', 'numberposts' => 1, 'orderby' => 'ID', 'order' => 'ASC' ) );
  if ( ! $navigation ) {
    return;
  }
  $menu_id = wp_create_nav_menu( 'ヘッダーナビ' );
  if ( is_wp_error( $menu_id ) ) {
    return;
  }
  $position = 0;
  $add      = function ( $blocks, $parent_id ) use ( &$add, &$position, $menu_id ) {
    foreach ( $blocks as $block ) {
      if ( ! in_array( $block['blockName'], array( 'core/navigation-link', 'core/navigation-submenu' ), true ) ) {
        continue;
      }
      $url = (string) ( $block['attrs']['url'] ?? '' );
      // 旧 Online contents（著者アーカイブ）は新しい URL にしておく
      if ( preg_match( '#/author/[^/?]+/?$#', $url ) ) {
        $url = raki_online_contents_url();
      }
      $item_id = wp_update_nav_menu_item( $menu_id, 0, array(
        'menu-item-title'     => $block['attrs']['label'] ?? '',
        'menu-item-url'       => $url,
        'menu-item-type'      => 'custom',
        'menu-item-status'    => 'publish',
        'menu-item-target'    => empty( $block['attrs']['opensInNewTab'] ) ? '' : '_blank',
        'menu-item-parent-id' => $parent_id,
        'menu-item-position'  => ++$position,
      ) );
      if ( ! is_wp_error( $item_id ) && ! empty( $block['innerBlocks'] ) ) {
        $add( $block['innerBlocks'], $item_id );
      }
    }
  };
  $add( parse_blocks( $navigation[0]->post_content ), 0 );

  $locations           = get_nav_menu_locations();
  $locations['header'] = $menu_id;
  set_theme_mod( 'nav_menu_locations', $locations );
  update_option( 'raki_header_menu_seeded', 1, false );
} );

// 「外観 → メニュー」を開いたときは、最後に編集したメニューではなく、表示に使っている「ヘッダーナビ」を開く
// （ほかのメニューはプルダウンで選べば今までどおり編集できる）
add_action( 'load-nav-menus.php', function () {
  $locations = get_nav_menu_locations();
  if ( isset( $_REQUEST['menu'] ) || isset( $_REQUEST['action'] ) || empty( $locations['header'] ) ) {
    return;
  }
  update_user_meta( get_current_user_id(), 'nav_menu_recently_edited', (int) $locations['header'] );
}, 20 );

// ログインしていない人には REST API のユーザー一覧・ユーザー情報を出さない
add_filter( 'rest_endpoints', function ( $endpoints ) {
  if ( is_user_logged_in() ) {
    return $endpoints;
  }
  foreach ( array_keys( $endpoints ) as $route ) {
    if ( strpos( $route, '/wp/v2/users' ) === 0 ) {
      unset( $endpoints[ $route ] );
    }
  }
  return $endpoints;
} );

// 投稿（オンラインコンテンツ）：コメント・トラックバック不可
add_action( 'init', function () {
  remove_post_type_support( 'post', 'comments' );
  remove_post_type_support( 'post', 'trackbacks' );
}, 20 );

add_filter( 'comments_open', function ( $open, $post_id ) {
  return get_post_type( $post_id ) === 'post' ? false : $open;
}, 10, 2 );

add_filter( 'pings_open', function ( $open, $post_id ) {
  return get_post_type( $post_id ) === 'post' ? false : $open;
}, 10, 2 );

add_filter( 'option_default_comment_status', function () {
  return 'closed';
} );

add_filter( 'option_default_ping_status', function () {
  return 'closed';
} );

// 広告記事一覧：1ページ20件
add_action( 'pre_get_posts', function ( $query ) {
  if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'advertisement' ) ) {
    return;
  }
  $query->set( 'posts_per_page', 20 );
} );

// 著書一覧：全件表示＋投稿日が新しい順
add_action( 'pre_get_posts', function ( $query ) {
  if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'books' ) ) {
    return;
  }
  $query->set( 'posts_per_page', -1 );
  $query->set( 'orderby', 'date' );
  $query->set( 'order', 'DESC' );
} );

// 紙媒体記事：媒体名・号・PDF（PDF は後から追加できる）
add_action( 'acf/include_fields', function () {
  if ( ! function_exists( 'acf_add_local_field_group' ) ) {
    return;
  }
  acf_add_local_field_group( array(
    'key'      => 'group_raki_paper',
    'title'    => '紙媒体記事',
    'fields'   => array(
      array(
        'key'          => 'field_raki_paper_media',
        'label'        => '媒体名',
        'name'         => 'paper_media',
        'type'         => 'text',
        'instructions' => '例）婦人画報',
        'required'     => 1,
      ),
      array(
        'key'          => 'field_raki_paper_issue',
        'label'        => '号・発行年月',
        'name'         => 'paper_issue',
        'type'         => 'text',
        'instructions' => '例）2023年12月号',
      ),
      array(
        'key'           => 'field_raki_paper_pdf',
        'label'         => 'PDF',
        'name'          => 'paper_pdf',
        'type'          => 'file',
        'return_format' => 'id',
        'mime_types'    => 'pdf',
      ),
    ),
    'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'paper' ) ) ),
  ) );
} );

// 紙媒体記事を媒体名ごとにまとめる（並びは管理画面の「順序」→ 新しい順、媒体は最初に出てきた順）
function raki_paper_groups() {
  $groups = array();
  $items  = get_posts( array(
    'post_type'      => 'paper',
    'posts_per_page' => -1,
    'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
  ) );
  foreach ( $items as $item ) {
    // 英語版では英語の媒体名・号・タイトル（空なら日本語）
    $media = function_exists( 'raki_en_meta' ) ? raki_en_meta( $item->ID, 'paper_media' ) : (string) get_post_meta( $item->ID, 'paper_media', true );
    $title = html_entity_decode( get_the_title( $item ), ENT_QUOTES, 'UTF-8' );
    $groups[ $media ][] = array(
      'issue' => function_exists( 'raki_en_meta' ) ? raki_en_meta( $item->ID, 'paper_issue' ) : (string) get_post_meta( $item->ID, 'paper_issue', true ),
      // 媒体名だけの記事は、タイトルに媒体名を入れて登録している
      'title' => $title !== $media ? $title : '',
      'pdf'   => wp_get_attachment_url( (int) get_post_meta( $item->ID, 'paper_pdf', true ) ),
    );
  }
  return $groups;
}

// [raki_paper_list limit="8"]：媒体ごとのカード（limit は媒体の数）
add_shortcode( 'raki_paper_list', function ( $atts ) {
  $atts   = shortcode_atts( array( 'limit' => -1 ), $atts );
  $groups = raki_paper_groups();
  if ( (int) $atts['limit'] > 0 ) {
    $groups = array_slice( $groups, 0, (int) $atts['limit'], true );
  }
  if ( ! $groups ) {
    return '';
  }

  $detail_cards = '';
  $name_cards   = '';
  foreach ( $groups as $media => $articles ) {
    $list = '';
    foreach ( $articles as $article ) {
      if ( $article['issue'] === '' && $article['title'] === '' && ! $article['pdf'] ) {
        continue;
      }
      $list .= '<li class="p-paper-card__item">';
      if ( $article['issue'] !== '' ) {
        $list .= '<span class="p-paper-card__issue">' . esc_html( $article['issue'] ) . '</span>';
      }
      if ( $article['title'] !== '' ) {
        $list .= '<span class="p-paper-card__title">' . esc_html( $article['title'] ) . '</span>';
      }
      if ( $article['pdf'] ) {
        $list .= '<a class="p-paper-card__pdf" href="' . esc_url( $article['pdf'] ) . '" target="_blank" rel="noopener noreferrer">PDF</a>';
      }
      $list .= '</li>';
    }
    $media_html = '<p class="p-paper-card__media">' . esc_html( $media ) . '</p>';
    if ( $list === '' ) {
      $name_cards .= '<div class="p-paper-card is-name-only">' . $media_html . '</div>';
    } else {
      $detail_cards .= '<div class="p-paper-card">' . $media_html . '<ul class="p-paper-card__list">' . $list . '</ul></div>';
    }
  }

  // 号・タイトルのあるカードを先に、媒体名だけのカードは後ろにまとめる（高さを別々にそろえるため）
  $html = '<div class="p-paper-cards">';
  if ( $detail_cards !== '' ) {
    $html .= '<div class="p-paper-cards__grid is-detail">' . $detail_cards . '</div>';
  }
  if ( $name_cards !== '' ) {
    $html .= '<div class="p-paper-cards__grid is-name-only">' . $name_cards . '</div>';
  }
  return $html . '</div>';
} );

// 著書：表紙が未登録か no-image.jpg のときは、タイトルだけの「文字の表紙」を出す
function raki_books_needs_text_cover( $post_id ) {
  if ( ! $post_id || get_post_type( $post_id ) !== 'books' ) {
    return false;
  }
  $thumbnail_id = (int) get_post_thumbnail_id( $post_id );
  return ! $thumbnail_id || basename( (string) get_attached_file( $thumbnail_id ) ) === 'no-image.jpg';
}

function raki_books_text_cover_title( $post_id ) {
  return '<span class="p-text-cover__title">' . esc_html( html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ) ) . '</span>';
}

add_filter( 'render_block_core/post-featured-image', function ( $html, $block, $instance ) {
  $post_id = isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : get_the_ID();
  if ( ! raki_books_needs_text_cover( $post_id ) ) {
    return $html;
  }
  return '<figure class="wp-block-post-featured-image p-text-cover">' . raki_books_text_cover_title( $post_id ) . '</figure>';
}, 10, 3 );

// 著書の詳細ページは media-text の「アイキャッチ画像を使用」で表紙を出している
add_filter( 'render_block_core/media-text', function ( $html, $block ) {
  if ( empty( $block['attrs']['useFeaturedImage'] ) || ! is_singular( 'books' ) || ! raki_books_needs_text_cover( get_the_ID() ) ) {
    return $html;
  }
  return preg_replace(
    '#<figure\s+class="wp-block-media-text__media"[^>]*>.*?</figure>#s',
    '<figure class="wp-block-media-text__media"><div class="p-text-cover">' . raki_books_text_cover_title( get_the_ID() ) . '</div></figure>',
    $html,
    1
  );
}, 10, 2 );

// フロントの more ボタン：8件以下のセクションでは出さない
add_filter( 'render_block', function ( $html, $block ) {
  if ( $block['blockName'] !== 'core/buttons' || ! is_front_page() || strpos( $html, 'c-more' ) === false ) {
    return $html;
  }
  $types = array(
    '/online-contents/' => 'post',
    '/author/'        => 'post',
    '/advertisement/' => 'advertisement',
    '/paper-media/'   => 'paper',
    '/books/'         => 'books',
  );
  foreach ( $types as $path => $post_type ) {
    if ( preg_match( '#href="[^"]*' . preg_quote( $path, '#' ) . '[^"]*"#', $html ) ) {
      $count = $post_type === 'paper' ? count( raki_paper_groups() ) : (int) wp_count_posts( $post_type )->publish;
      return $count > 8 ? $html : '';
    }
  }
  return $html;
}, 10, 2 );

add_shortcode( 'raki_online_filter', function () {
  $terms = get_categories( array( 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_category' ) ) ) );
  return raki_filter_buttons( raki_online_contents_url(), 'oc', $terms );
} );

// カテゴリ切り替えボタン（All ＋ 各カテゴリ。$var はクエリ文字列のキー）
function raki_filter_buttons( $base, $var, $terms ) {
  $current = sanitize_title( (string) get_query_var( $var ) );
  $items   = array( array( 'All', $base, $current === '' ) );
  foreach ( $terms as $term ) {
    $items[] = array( function_exists( "raki_term_label" ) ? raki_term_label( $term ) : $term->name, add_query_arg( $var, $term->slug, $base ), $current === $term->slug );
  }

  $html = '<ul class="c-filter">';
  foreach ( $items as [ $label, $url, $active ] ) {
    $html .= sprintf(
      '<li><a href="%s"%s>%s</a></li>',
      esc_url( $url ),
      $active ? ' class="is-active" aria-current="page"' : '',
      esc_html( $label )
    );
  }
  return $html . '</ul>';
}

// 著書一覧（/books/）：?bc=著書カテゴリーのスラッグ で絞り込み
add_filter( 'query_vars', function ( $vars ) {
  $vars[] = 'bc';
  return $vars;
} );

function raki_books_category_tax_query() {
  $slug = sanitize_title( (string) get_query_var( 'bc' ) );
  if ( $slug === '' ) {
    return array();
  }
  return array( array( 'taxonomy' => 'books_category', 'field' => 'slug', 'terms' => $slug ) );
}

add_action( 'pre_get_posts', function ( $query ) {
  if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'books' ) ) {
    return;
  }
  $tax_query = raki_books_category_tax_query();
  if ( $tax_query ) {
    $query->set( 'tax_query', $tax_query );
  }
}, 20 );

// 「メインクエリを継承」していない Query ループでも絞り込みが効くように
add_filter( 'query_loop_block_query_vars', function ( $vars ) {
  if ( ! is_post_type_archive( 'books' ) || ( $vars['post_type'] ?? '' ) !== 'books' ) {
    return $vars;
  }
  $tax_query = raki_books_category_tax_query();
  if ( $tax_query ) {
    $vars['tax_query'] = $tax_query;
  }
  return $vars;
} );

// 著書一覧の Query ループの直前にカテゴリボタンを出す（テンプレートはサイトエディター側でも可）
// 一覧には p-online-results を付け、Online contents と同じ JS で切り替える
add_filter( 'render_block_core/query', function ( $html, $block ) {
  static $done = false;
  $query = $block['attrs']['query'] ?? array();
  $is_books_list = ! empty( $query['inherit'] ) || ( $query['postType'] ?? '' ) === 'books';
  if ( $done || is_admin() || ! is_post_type_archive( 'books' ) || ! $is_books_list ) {
    return $html;
  }
  $terms = get_terms( array( 'taxonomy' => 'books_category', 'hide_empty' => true ) );
  if ( is_wp_error( $terms ) || ! $terms ) {
    return $html;
  }
  $done = true;

  $tags = new WP_HTML_Tag_Processor( $html );
  if ( $tags->next_tag() ) {
    $tags->add_class( 'p-online-results' );
    $html = $tags->get_updated_html();
  }
  return raki_filter_buttons( get_post_type_archive_link( 'books' ), 'bc', $terms ) . $html;
}, 10, 2 );

add_shortcode( 'raki_pagenavi', function () {
  if ( ! function_exists( 'wp_pagenavi' ) ) {
    return '';
  }
  return (string) wp_pagenavi( array(
    'echo'    => false,
    'options' => array(
      'pages_text'    => '',
      'current_text'  => '%PAGE_NUMBER%',
      'page_text'     => '%PAGE_NUMBER%',
      'first_text'    => '',
      'last_text'     => '',
      'prev_text'     => '‹',
      'next_text'     => '›',
      'dotleft_text'  => '…',
      'dotright_text' => '…',
      'num_pages'     => 5,
      'always_show'   => false,
      'style'         => 1,
    ),
  ) );
} );

add_action( 'wp_enqueue_scripts', function () {
  wp_dequeue_style( 'wp-pagenavi' );
}, 20 );

// 投稿ページデフォルト
add_filter('block_editor_post_type_template', function($template, $post_type) {
  if ($post_type !== 'post') {
      return $template; // 投稿タイプが post 以外なら何もしない
  }

  // 新規投稿作成時のみ初期ブロックを指定
  return [
      ['core/paragraph', ['content' => 'タイトルにブログタイトルを記載']],
      ['core/image', []],
      ['core/paragraph', ['content' => '本文や説明文を入力']],
  ];
}, 10, 2);
  //カスタム投稿

function create_custom_post_type() {
  register_post_type(
    'books', // ← 投稿タイプのスラッグ
    array(
      'labels' => array(
        'name'          => '著書', // 管理画面メニューに表示される名前
        'singular_name' => '著書',
      ),
      'public'        => true, // 管理画面とフロント両方に表示
      'has_archive'   => true, // アーカイブページ有効
      'menu_position' => 5, // 投稿の下あたりに表示
      'menu_icon'     => 'dashicons-book', // アイコン（WordPress公式アイコンから）
      'show_in_rest'  => true, // ← これがブロックエディタ（Gutenberg）対応のポイント！
      'supports'      => array('title', 'editor', 'thumbnail', 'excerpt'),
      // メタ（出版社・出版日・価格）は投稿本文の books-meta-fields で表示
      'template' => array(
        array( 'core/paragraph', array(
          'placeholder' => 'この本の説明文を入力...',
        )),
        array( 'core/group', array(
          'className' => 'books-meta-fields',
        ), array(
          array( 'core/heading', array(
            'level' => 4,
            'content' => '出版社',
          )),
          array( 'core/paragraph', array(
            'placeholder' => '出版社を入力',
            'metadata' => array(
              'bindings' => array(
                'content' => array(
                  'source' => 'core/post-meta',
                  'args' => array( 'key' => 'publisher' ),
                ),
              ),
            ),
          )),
          array( 'core/heading', array(
            'level' => 4,
            'content' => '出版日',
          )),
          array( 'core/paragraph', array(
            'placeholder' => '出版日を入力',
            'metadata' => array(
              'bindings' => array(
                'content' => array(
                  'source' => 'core/post-meta',
                  'args' => array( 'key' => 'published_date' ),
                ),
              ),
            ),
          )),
          array( 'core/heading', array(
            'level' => 4,
            'content' => '価格',
          )),
          array( 'core/paragraph', array(
            'placeholder' => '価格を入力',
            'metadata' => array(
              'bindings' => array(
                'content' => array(
                  'source' => 'core/post-meta',
                  'args' => array( 'key' => 'price' ),
                ),
              ),
            ),
          )),
        )),
      ),
    )
  );
  register_post_type(
    'news', // ← 投稿タイプのスラッグ
    array(
      'labels' => array(
        'name'          => 'お知らせ', // 管理画面メニューに表示される名前
        'singular_name' => 'お知らせ',
      ),
      'public'        => true, // 管理画面とフロント両方に表示
      'has_archive'   => true, // アーカイブページ有効
      'menu_position' => 5, // 投稿の下あたりに表示
      'menu_icon'     => 'dashicons-info-outline', // アイコン（WordPress公式アイコンから）
      'show_in_rest'  => true, // ← これがブロックエディタ（Gutenberg）対応のポイント！
      'supports'      => array('title', 'editor', 'thumbnail', 'excerpt', 'custom-fields'),
    )
  );
  register_post_type(
    'advertisement',
    array(
      'labels' => array(
        'name'          => '広告記事',
        'singular_name' => '広告記事',
      ),
      'public'        => true,
      'has_archive'   => true,
      'menu_position' => 5,
      'menu_icon'     => 'dashicons-megaphone',
      'show_in_rest'  => true,
      'supports'      => array('title', 'editor', 'thumbnail'),
    )
  );
  register_post_type(
    'paper',
    array(
      'labels' => array(
        'name'          => '紙媒体記事',
        'singular_name' => '紙媒体記事',
      ),
      'public'             => true,
      'publicly_queryable' => true,
      'has_archive'        => 'paper-media',
      'rewrite'            => array( 'slug' => 'paper-media' ),
      'menu_position'      => 5,
      'menu_icon'          => 'dashicons-media-document',
      'show_in_rest'       => true,
      'supports'           => array('title', 'page-attributes'),
    )
  );
}
add_action('init', 'create_custom_post_type');

// カスタム投稿「著書」にカテゴリー的なタクソノミーを作る
function create_books_taxonomies() {
    // 階層あり（カテゴリータイプ）
    register_taxonomy(
        'books_category', // タクソノミーのスラッグ
        'books',          // 関連付ける投稿タイプ
        array(
            'labels' => array(
                'name'          => '著書カテゴリー',
                'singular_name' => '著書カテゴリー',
                'all_items'     => 'すべてのカテゴリー',
                'edit_item'     => 'カテゴリーを編集',
                'add_new_item'  => '新規カテゴリーを追加',
            ),
            'public'       => true,
            'publicly_queryable' => false, // 一覧ページ（/books_category/... など）は出さない。絞り込みは ?bc= で行う
            'rewrite'      => false,
            'hierarchical' => true, // ← trueでカテゴリータイプ
            'show_in_rest' => true, // ← Gutenberg対応
        )
    );

    // 階層なし（タグタイプ）
    register_taxonomy(
        'books_tag',
        'books',
        array(
            'labels' => array(
                'name'          => '著書タグ',
                'singular_name' => '著書タグ',
                'all_items'     => 'すべてのタグ',
                'edit_item'     => 'タグを編集',
                'add_new_item'  => '新規タグを追加',
            ),
            'public'       => true,
            'publicly_queryable' => false, // 一覧ページ（/books_category/... など）は出さない。絞り込みは ?bc= で行う
            'rewrite'      => false,
            'hierarchical' => false, // ← falseでタグタイプ
            'show_in_rest' => true,
        )
    );
}
add_action('init', 'create_books_taxonomies');

// カスタム投稿「お知らせ」にカテゴリー的なタクソノミーを作る
function create_news_taxonomies() {
    // 階層あり（カテゴリータイプ）
    register_taxonomy(
        'news_category', // タクソノミーのスラッグ
        'news',          // 関連付ける投稿タイプ
        array(
            'labels' => array(
                'name'          => 'お知らせカテゴリー',
                'singular_name' => 'お知らせカテゴリー',
                'all_items'     => 'すべてのカテゴリー',
                'edit_item'     => 'カテゴリーを編集',
                'add_new_item'  => '新規カテゴリーを追加',
            ),
            'public'       => true,
            'publicly_queryable' => false, // 一覧ページ（/books_category/... など）は出さない。絞り込みは ?bc= で行う
            'rewrite'      => false,
            'hierarchical' => true, // ← trueでカテゴリータイプ
            'show_in_rest' => true, // ← Gutenberg対応
        )
    );

    // 階層なし（タグタイプ）
    register_taxonomy(
        'news_tag',
        'news',
        array(
            'labels' => array(
                'name'          => 'お知らせタグ',
                'singular_name' => 'お知らせタグ',
                'all_items'     => 'すべてのタグ',
                'edit_item'     => 'タグを編集',
                'add_new_item'  => '新規タグを追加',
            ),
            'public'       => true,
            'publicly_queryable' => false, // 一覧ページ（/books_category/... など）は出さない。絞り込みは ?bc= で行う
            'rewrite'      => false,
            'hierarchical' => false, // ← falseでタグタイプ
            'show_in_rest' => true,
        )
    );
}
add_action('init', 'create_news_taxonomies');

/**
 * books用ACFカスタムフィールド登録　ACF入力値が本文へ反映される
 */
add_action( 'init', function() {

  $books_meta_keys = array( 'publisher', 'price', 'published_date' );

  foreach ( $books_meta_keys as $meta_key ) {
      register_post_meta( 'books', $meta_key, array(
          'show_in_rest'  => true,
          'single'        => true,
          'type'          => 'string',
          'auth_callback' => '__return_true',
      ) );
  }

} );

//css追加　ブロックごとのスタイリング
//独自スタイルの追加
function custom_block_styles() {
    // 独自のブロックスタイルを登録する
    register_block_style(
        'core/group', // ブロック名
        array(
            'name'         => 'width__contact', // スタイル名
            'label'        => 'コンタクトフォーム幅', // スタイルの表示名
        )
    );
    register_block_style(
        'core/spacer', // ブロック名
        array(
            'name'         => 'sp-none', // スタイル名
            'label'        => 'スマホ時に余白を見せない', // スタイルの表示名
        )
    );
}
add_action( 'init', 'custom_block_styles' );

// Contact Form 7: 送信ボタンは常に押せる。未入力・未同意は送信後にエラー表示
add_filter( 'wpcf7_contact_form_properties', function ( $properties ) {
  $settings = isset( $properties['additional_settings'] ) ? $properties['additional_settings'] : '';
  if ( strpos( $settings, 'acceptance_as_validation' ) === false ) {
    $properties['additional_settings'] = trim( $settings . "\nacceptance_as_validation: on" );
  }

  if ( isset( $properties['messages'] ) && is_array( $properties['messages'] ) ) {
    if ( empty( $properties['messages']['validation_error'] ) ) {
      $properties['messages']['validation_error'] = '入力内容に不備があります。確認して再度送信してください。';
    }
  }

  return $properties;
} );
