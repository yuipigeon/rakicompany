// 投稿編集画面：アイキャッチ画像の欄に「表示位置」（フォーカルポイント）を足す
// 値はカスタムフィールド raki_thumb_focal（{ x, y }：0〜1）に保存し、表示側で object-position にする
(function (wp) {
  const { createElement: el, Fragment } = wp.element;
  const { FocalPointPicker, Button } = wp.components;
  const { useSelect, useDispatch } = wp.data;
  const META_KEY = "raki_thumb_focal";
  const CENTER = { x: 0.5, y: 0.5 };

  const FocalControl = () => {
    const { imageUrl, focal, hasMeta } = useSelect((select) => {
      const editor = select("core/editor");
      const mediaId = editor.getEditedPostAttribute("featured_media");
      const meta = editor.getEditedPostAttribute("meta") || {};
      const media = mediaId ? select("core").getMedia(mediaId, { context: "view" }) : null;
      return {
        imageUrl: media ? media.source_url : "",
        focal: meta[META_KEY],
        hasMeta: Object.prototype.hasOwnProperty.call(meta, META_KEY),
      };
    }, []);
    const { editPost } = useDispatch("core/editor");

    if (!imageUrl || !hasMeta) return null;

    const value = focal && typeof focal.x === "number" ? focal : CENTER;
    const isCenter = value.x === CENTER.x && value.y === CENTER.y;
    // FocalPointPicker は onDragEnd() を引数なしで呼んだあと onChange(point) で確定値を渡すので、onChange だけで保存する
    const save = (next) =>
      next &&
      editPost({
        meta: {
          [META_KEY]: {
            x: Math.round(next.x * 100) / 100,
            y: Math.round(next.y * 100) / 100,
          },
        },
      });

    return el(
      "div",
      { className: "raki-thumb-focal", style: { marginTop: "16px" } },
      el(FocalPointPicker, {
        __nextHasNoMarginBottom: true,
        label: "表示位置（一覧などで切り抜かれるときの中心）",
        url: imageUrl,
        value,
        onChange: save,
      }),
      el(
        Button,
        {
          variant: "secondary",
          size: "small",
          style: { marginTop: "8px" },
          disabled: isCenter,
          onClick: () => editPost({ meta: { [META_KEY]: null } }),
        },
        "中央に戻す"
      )
    );
  };

  wp.hooks.addFilter(
    "editor.PostFeaturedImage",
    "rakicompany/thumb-focal",
    (Original) => (props) => el(Fragment, null, el(Original, props), el(FocalControl))
  );
})(window.wp);
