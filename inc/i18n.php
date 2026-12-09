<?php
/**
 * 英語版（Polylang）まわり
 *
 * - 日本語（既定）は今の URL のまま、英語は /en/ から始まる
 * - 翻訳するのは固定ページだけ。記事・著書・広告記事・紙媒体・お知らせは英語版でも同じものを並べる
 * - テンプレートの日本語の見出し・ボタンは、英語版では下の辞書で英語にする
 */

// 英語版を表示中か
function raki_is_en() {
	return function_exists( 'pll_current_language' ) && pll_current_language() === 'en';
}

// 英語版の一覧ページがある投稿タイプと、その URL の名前
function raki_en_archives() {
	return array(
		'books'         => 'books',
		'news'          => 'news',
		'advertisement' => 'advertisement',
		'paper'         => 'paper-media',
	);
}

/* ------------------------------------------------------------------
 * 1. 翻訳しない投稿タイプ・タクソノミー（英語版でも同じ一覧を出す）
 * ------------------------------------------------------------------ */
add_filter( 'pll_get_post_types', function ( $post_types ) {
	foreach ( array( 'post', 'books', 'news', 'advertisement', 'paper' ) as $type ) {
		unset( $post_types[ $type ] );
	}
	return $post_types;
}, 20 );

add_filter( 'pll_get_taxonomies', function ( $taxonomies ) {
	foreach ( array( 'category', 'post_tag', 'books_category', 'books_tag', 'news_category', 'news_tag' ) as $taxonomy ) {
		unset( $taxonomies[ $taxonomy ] );
	}
	return $taxonomies;
}, 20 );

// 英語の投稿ページ（/en/articles/）などで、翻訳しない投稿タイプに Polylang が付ける言語の絞り込みを外す
add_action( 'pre_get_posts', function ( $query ) {
	if ( is_admin() || ! function_exists( 'pll_is_translated_post_type' ) ) {
		return;
	}
	$types = array_filter( (array) ( $query->get( 'post_type' ) ?: ( $query->is_home() || $query->is_category() ? 'post' : '' ) ) );
	if ( ! $types || $types === array( 'any' ) ) {
		return;
	}
	foreach ( $types as $type ) {
		if ( pll_is_translated_post_type( $type ) ) {
			return;
		}
	}
	$query->set( 'lang', '' );
	$tax_query = $query->get( 'tax_query' );
	if ( is_array( $tax_query ) ) {
		$query->set( 'tax_query', array_values( array_filter( $tax_query, function ( $clause ) {
			return ! is_array( $clause ) || ( $clause['taxonomy'] ?? '' ) !== 'language';
		} ) ) );
	}
}, 1000 );

/* ------------------------------------------------------------------
 * 2. 英語版の一覧ページ（/en/books/ など）
 * ------------------------------------------------------------------ */
add_action( 'init', function () {
	foreach ( raki_en_archives() as $post_type => $slug ) {
		add_rewrite_rule( '^en/' . $slug . '/?$', 'index.php?post_type=' . $post_type, 'top' );
		add_rewrite_rule( '^en/' . $slug . '/page/([0-9]+)/?$', 'index.php?post_type=' . $post_type . '&paged=$matches[1]', 'top' );
	}
} );

// 英語版では一覧ページへのリンクも /en/ 付きにする
add_filter( 'post_type_archive_link', function ( $link, $post_type ) {
	if ( ! raki_is_en() || ! isset( raki_en_archives()[ $post_type ] ) || is_admin() ) {
		return $link;
	}
	return home_url( '/en/' . raki_en_archives()[ $post_type ] . '/' );
}, 10, 2 );

// 英語の固定ページは、日本語ページ用のテンプレート（page-privacy-policy など）を同じように使う
add_filter( 'page_template_hierarchy', function ( $templates ) {
	if ( ! function_exists( 'pll_get_post' ) || ! is_page() ) {
		return $templates;
	}
	$ja_id = pll_get_post( get_queried_object_id(), 'ja' );
	if ( $ja_id && $ja_id !== get_queried_object_id() ) {
		array_unshift( $templates, 'page-' . get_post_field( 'post_name', $ja_id ) );
	}
	return $templates;
} );

/* ------------------------------------------------------------------
 * 3. テンプレートの日本語 → 英語
 * ------------------------------------------------------------------ */
function raki_en_dictionary() {
	return array(
		'- 全てのオンライン記事 -'   => '- All Online Articles -',
		'- オンライン記事 -'         => '- Online Articles -',
		'- 広告記事一覧 -'           => '- Advertorials -',
		'- 紙媒体記事 -'             => '- Print Articles -',
		'- 全ての書籍 / 雑誌 -'      => '- All Books / Magazines -',
		'- 全ての書籍 -'             => '- All Books -',
		'記事はまだありません。'     => 'No articles yet.',
		'著書はまだありません。'     => 'No books yet.',
		'東京都港区高輪'             => 'Takanawa, Minato-ku, Tokyo',
		'※ オランダ、ベルギー、インドネシア、タイなどの記事は' => '* For articles on the Netherlands, Belgium, Indonesia, Thailand and more, see',
		'をご覧ください。'           => '.',
	);
}

// 比べるときは前後の空白・連続した空白・ダッシュの違いを無視する
function raki_en_normalize( $text ) {
	$text = str_replace( array( '–', '—', '&#8211;', '&#8212;' ), '-', $text );
	return trim( preg_replace( '/[\s　]+/u', ' ', $text ) );
}

function raki_en_translate_html( $html ) {
	static $dictionary = null;
	if ( null === $dictionary ) {
		$dictionary = array();
		foreach ( raki_en_dictionary() as $ja => $en ) {
			$dictionary[ raki_en_normalize( $ja ) ] = $en;
		}
	}
	return preg_replace_callback(
		'/>([^<>]*[\x{3040}-\x{30ff}\x{4e00}-\x{9fff}][^<>]*)</u',
		function ( $m ) use ( $dictionary ) {
			$key = raki_en_normalize( $m[1] );
			if ( ! isset( $dictionary[ $key ] ) ) {
				return $m[0];
			}
			// 元の前後の空白は残す
			preg_match( '/^(\s*).*?(\s*)$/su', $m[1], $space );
			return '>' . $space[1] . $dictionary[ $key ] . $space[2] . '<';
		},
		$html
	);
}

// 英語版では、サイト内の一覧・固定ページへのリンクを /en/ 付きにする（/en/ が既にあるもの、画像などは除く）
function raki_en_localize_links( $html ) {
	$home  = preg_quote( untrailingslashit( home_url() ), '#' );
	$paths = 'online-contents|books|advertisement|paper-media|news|profile|privacy-policy';
	return preg_replace_callback(
		'#href="(' . $home . ')?/(?!en/)((?:' . $paths . ')/?(?:[?\#][^"]*)?|[?\#][^"]*)?"#',
		function ( $m ) {
			$path = $m[2] ?? '';
			// 固定ページは英語版の URL（翻訳があれば）に置き換える
			if ( preg_match( '#^(profile|privacy-policy|online-contents)/?(.*)$#', $path, $page ) && function_exists( 'pll_get_post' ) ) {
				$ja = get_page_by_path( $page[1] );
				$en = $ja ? pll_get_post( $ja->ID, 'en' ) : 0;
				if ( $en ) {
					return 'href="' . esc_url( get_permalink( $en ) . ltrim( $page[2], '/' ) ) . '"';
				}
			}
			return 'href="' . esc_url( home_url( '/en/' . $path ) ) . '"';
		},
		$html
	);
}

add_filter( 'render_block', function ( $html, $block ) {
	if ( is_admin() || ! raki_is_en() || $html === '' ) {
		return $html;
	}
	$names = array( 'core/heading', 'core/paragraph', 'core/button', 'core/query-no-results', 'core/group' );
	if ( ! in_array( $block['blockName'], $names, true ) ) {
		return $html;
	}
	if ( $block['blockName'] === 'core/group' ) {
		// グループは中のブロックで処理済みなので、グループ自身の文言だけを見る
		return raki_en_translate_html( $html );
	}
	return raki_en_localize_links( raki_en_translate_html( $html ) );
}, 20, 2 );

/* ------------------------------------------------------------------
 * 4. カテゴリーの英語名（絞り込みボタン用）
 * ------------------------------------------------------------------ */
add_action( 'acf/include_fields', function () {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}
	acf_add_local_field_group( array(
		'key'      => 'group_raki_term_name_en',
		'title'    => '英語版',
		'fields'   => array(
			array(
				'key'          => 'field_raki_term_name_en',
				'label'        => '英語名',
				'name'         => 'name_en',
				'type'         => 'text',
				'instructions' => '英語版の絞り込みボタンに出す名前。空なら日本語の名前を出します。',
			),
		),
		'location' => array(
			array( array( 'param' => 'taxonomy', 'operator' => '==', 'value' => 'category' ) ),
			array( array( 'param' => 'taxonomy', 'operator' => '==', 'value' => 'books_category' ) ),
		),
	) );
} );

function raki_term_label( $term ) {
	if ( raki_is_en() ) {
		$name_en = trim( (string) get_term_meta( $term->term_id, 'name_en', true ) );
		if ( $name_en !== '' ) {
			return $name_en;
		}
	}
	return $term->name;
}

/* ------------------------------------------------------------------
 * 4-2. 記事・著書・広告記事・紙媒体・お知らせの英語タイトル
 *   英語版の一覧では、英語タイトルが入っていればそれを出す。空なら日本語のまま。
 * ------------------------------------------------------------------ */
function raki_en_title_post_types() {
	return array( 'post', 'books', 'advertisement', 'news', 'paper' );
}

add_action( 'acf/include_fields', function () {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}
	$location = array();
	foreach ( raki_en_title_post_types() as $post_type ) {
		$location[] = array( array( 'param' => 'post_type', 'operator' => '==', 'value' => $post_type ) );
	}
	acf_add_local_field_group( array(
		'key'      => 'group_raki_title_en',
		'title'    => '英語版',
		'position' => 'side',
		'fields'   => array(
			array(
				'key'          => 'field_raki_title_en',
				'label'        => '英語タイトル',
				'name'         => 'title_en',
				'type'         => 'textarea',
				'rows'         => 3,
				'new_lines'    => '',
				'instructions' => '英語版の一覧に出すタイトル。空なら日本語のタイトルを出します。',
			),
		),
		'location' => $location,
	) );
	acf_add_local_field_group( array(
		'key'        => 'group_raki_paper_en',
		'title'      => '英語版（紙媒体）',
		'position'   => 'side',
		'menu_order' => 1,
		'fields'     => array(
			array(
				'key'          => 'field_raki_paper_media_en',
				'label'        => '媒体名（英語）',
				'name'         => 'paper_media_en',
				'type'         => 'text',
				'instructions' => '空なら日本語の媒体名を出します。',
			),
			array(
				'key'          => 'field_raki_paper_issue_en',
				'label'        => '号（英語）',
				'name'         => 'paper_issue_en',
				'type'         => 'text',
				'instructions' => '空なら日本語の号を出します。',
			),
		),
		'location'   => array(
			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'paper' ) ),
		),
	) );
} );

// 英語版なら「{key}_en」を、空なら日本語の値を返す
function raki_en_meta( $post_id, $key ) {
	if ( raki_is_en() ) {
		$en = trim( (string) get_post_meta( $post_id, $key . '_en', true ) );
		if ( $en !== '' ) {
			return $en;
		}
	}
	return (string) get_post_meta( $post_id, $key, true );
}

add_filter( 'the_title', function ( $title, $post_id = 0 ) {
	if ( is_admin() || ! $post_id || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! raki_is_en() ) {
		return $title;
	}
	if ( ! in_array( get_post_type( $post_id ), raki_en_title_post_types(), true ) ) {
		return $title;
	}
	$en = trim( (string) get_post_meta( $post_id, 'title_en', true ) );
	return $en !== '' ? esc_html( $en ) : $title;
}, 10, 2 );

// 英語版のアイキャッチの alt も英語タイトルにする（alt は日本語タイトルで登録されているため）
add_filter( 'post_thumbnail_html', function ( $html, $post_id ) {
	if ( ! $html || is_admin() || ! raki_is_en() || ! in_array( get_post_type( $post_id ), raki_en_title_post_types(), true ) ) {
		return $html;
	}
	$en = trim( (string) get_post_meta( $post_id, 'title_en', true ) );
	if ( $en === '' ) {
		return $html;
	}
	return preg_replace( '/\salt="[^"]*"/', ' alt="' . esc_attr( $en ) . '"', $html, 1 );
}, 20, 2 );

// 英語版の日付は「November 12, 2025」の形にする
add_filter( 'option_date_format', function ( $format ) {
	return ( ! is_admin() && raki_is_en() ) ? 'F j, Y' : $format;
} );

/* ------------------------------------------------------------------
 * 5. 言語の切り替え（画面の左下）
 * ------------------------------------------------------------------ */

// 今のページの、もう一方の言語の URL
function raki_other_language_url() {
	$to_en = ! raki_is_en();
	// 翻訳のある固定ページ・トップは Polylang の対応ページへ
	if ( ( is_page() || is_front_page() || is_home() ) && function_exists( 'pll_get_post' ) ) {
		$id    = is_home() ? (int) get_option( 'page_for_posts' ) : get_queried_object_id();
		$other = $id ? pll_get_post( $id, $to_en ? 'en' : 'ja' ) : 0;
		if ( $other ) {
			$url = (int) get_option( 'page_on_front' ) === (int) pll_get_post( $other, 'ja' ) ? pll_home_url( $to_en ? 'en' : 'ja' ) : get_permalink( $other );
			$paged = (int) get_query_var( 'paged' );
			if ( is_home() && $paged > 1 ) {
				$url = trailingslashit( $url ) . 'page/' . $paged . '/';
			}
			return add_query_arg( array_map( 'rawurlencode', wp_unslash( $_GET ) ), $url );
		}
	}
	// 英語版のある一覧（/books/ ⇔ /en/books/）は /en/ を付け外しする
	$post_type = is_post_type_archive() ? get_query_var( 'post_type' ) : '';
	if ( $post_type && isset( raki_en_archives()[ $post_type ] ) ) {
		$path = $to_en ? '/en/' : '/';
		$url  = home_url( $path . raki_en_archives()[ $post_type ] . '/' );
		$paged = (int) get_query_var( 'paged' );
		if ( $paged > 1 ) {
			$url .= 'page/' . $paged . '/';
		}
		return add_query_arg( array_map( 'rawurlencode', wp_unslash( $_GET ) ), $url );
	}
	// それ以外（著書の詳細など翻訳のないページ）はトップへ
	return function_exists( 'pll_home_url' ) ? pll_home_url( $to_en ? 'en' : 'ja' ) : home_url( '/' );
}

// 画面の左下に、言語の切り替え（JA | EN）を出す（GTranslate のフロートと同じ位置）
add_action( 'wp_footer', function () {
	if ( ! function_exists( 'pll_current_language' ) ) {
		return;
	}
	$is_en = raki_is_en();
	$other = raki_other_language_url();
	$items = array(
		array( 'code' => 'JA', 'lang' => 'ja', 'label' => '日本語', 'current' => ! $is_en ),
		array( 'code' => 'EN', 'lang' => 'en', 'label' => 'English', 'current' => $is_en ),
	);
	echo '<nav class="p-lang-switch" aria-label="Language">';
	foreach ( $items as $i => $item ) {
		if ( $i > 0 ) {
			echo '<span class="p-lang-switch__sep" aria-hidden="true">|</span>';
		}
		if ( $item['current'] ) {
			printf( '<span class="p-lang-switch__item is-current" lang="%s" aria-current="true" title="%s">%s</span>', esc_attr( $item['lang'] ), esc_attr( $item['label'] ), esc_html( $item['code'] ) );
		} else {
			printf( '<a class="p-lang-switch__item" href="%s" hreflang="%s" lang="%s" title="%s">%s</a>', esc_url( $other ), esc_attr( $item['lang'] ), esc_attr( $item['lang'] ), esc_attr( $item['label'] ), esc_html( $item['code'] ) );
		}
	}
	echo '</nav>';
} );

/* ------------------------------------------------------------------
 * 6. 英語版の SEO（説明文・サイト名）
 * ------------------------------------------------------------------ */
add_filter( 'ssp_output_description', function ( $description ) {
	if ( raki_is_en() && ( is_front_page() || is_home() || is_post_type_archive() ) ) {
		return 'Raki Company Co., Ltd. – travel journalism and editorial direction by Sachiko Suzuki. Travel media production, overseas reporting and press trip coordination for tourism boards, airlines and publishers.';
	}
	return $description;
} );
add_filter( 'ssp_output_og_description', function ( $description ) {
	return raki_is_en() ? apply_filters( 'ssp_output_description', $description ) : $description;
} );
add_filter( 'ssp_output_og_locale', function ( $locale ) {
	return raki_is_en() ? 'en_US' : $locale;
} );

// 英語版のタイトル（トップ・一覧）
add_filter( 'post_type_archive_title', function ( $title, $post_type ) {
	$en = array( 'books' => 'Books', 'news' => 'News', 'advertisement' => 'Advertorials', 'paper' => 'Print Articles' );
	return raki_is_en() && isset( $en[ $post_type ] ) ? $en[ $post_type ] : $title;
}, 10, 2 );

add_filter( 'ssp_output_title', function ( $title ) {
	if ( raki_is_en() && is_front_page() ) {
		return 'Raki Company Co., Ltd. | Travel Journalist & Editorial Director Sachiko Suzuki';
	}
	return $title;
} );
add_filter( 'ssp_output_og_title', function ( $title ) {
	return raki_is_en() && is_front_page() ? apply_filters( 'ssp_output_title', $title ) : $title;
} );

// 言語で分けない一覧（/books/ ⇔ /en/books/ など）にも、日本語版・英語版の対応（hreflang）を出す
add_action( 'wp_head', function () {
	$post_type = is_post_type_archive() ? get_query_var( 'post_type' ) : '';
	if ( ! $post_type || ! isset( raki_en_archives()[ $post_type ] ) ) {
		return;
	}
	$slug = raki_en_archives()[ $post_type ];
	printf( "<link rel=\"alternate\" href=\"%s\" hreflang=\"ja\" />\n", esc_url( home_url( '/' . $slug . '/' ) ) );
	printf( "<link rel=\"alternate\" href=\"%s\" hreflang=\"en\" />\n", esc_url( home_url( '/en/' . $slug . '/' ) ) );
	printf( "<link rel=\"alternate\" href=\"%s\" hreflang=\"x-default\" />\n", esc_url( home_url( '/' . $slug . '/' ) ) );
} );
