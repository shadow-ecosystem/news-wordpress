"use strict";

const UPSTREAM_HEADERS = {
  "User-Agent":
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36",
  Accept: "application/json, text/plain, */*",
  "Accept-Language": "bn-BD,bn;q=0.9,en;q=0.8",
  Referer: "https://www.prothomalo.com/",
};

function sendJson(res, statusCode, payload, cacheHeader) {
  res.setHeader("Content-Type", "application/json; charset=utf-8");
  res.setHeader("Access-Control-Allow-Origin", "*");
  res.setHeader("Access-Control-Allow-Methods", "GET, OPTIONS");
  if (cacheHeader) {
    res.setHeader("Cache-Control", cacheHeader);
  }
  if (typeof res.status === "function" && typeof res.json === "function") {
    res.status(statusCode).json(payload);
    return;
  }
  res.statusCode = statusCode;
  res.end(JSON.stringify(payload));
}

function getQueryParam(req, name) {
  if (req && req.query && typeof req.query[name] === "string") {
    return req.query[name];
  }
  try {
    const u = new URL((req && req.url) || "/", "http://localhost");
    return u.searchParams.get(name) || "";
  } catch (_) {
    return "";
  }
}

async function fetchUpstreamJson(url, extraHeaders) {
  const ctrl = new AbortController();
  const timer = setTimeout(() => ctrl.abort(), 12000);
  try {
    const resp = await fetch(url, {
      method: "GET",
      headers: { ...UPSTREAM_HEADERS, ...(extraHeaders || {}) },
      signal: ctrl.signal,
    });
    if (!resp.ok) {
      throw new Error(`upstream_http_${resp.status}`);
    }
    const text = await resp.text();
    return JSON.parse(text);
  } finally {
    clearTimeout(timer);
  }
}

function compactStory(st) {
  if (!st || typeof st !== "object") return null;
  const altHomeDef =
    st.alternative && st.alternative.home && st.alternative.home.default
      ? st.alternative.home.default
      : null;
  const altHero = altHomeDef && altHomeDef["hero-image"] ? altHomeDef["hero-image"] : null;
  const hasPrimaryKey = Boolean(
    (altHero && altHero["hero-image-s3-key"]) || st["hero-image-s3-key"]
  );

  let fallbackImageKey = null;
  let fallbackImageMeta = null;
  if (!hasPrimaryKey && Array.isArray(st.cards)) {
    outer: for (const card of st.cards) {
      const els = card && Array.isArray(card["story-elements"]) ? card["story-elements"] : [];
      for (const el of els) {
        if (el && el.type === "image" && el["image-s3-key"]) {
          fallbackImageKey = el["image-s3-key"];
          fallbackImageMeta = el.metadata || el["image-metadata"] || null;
          break outer;
        }
      }
    }
  }

  const rawExcerpt =
    (st.metadata && (st.metadata.excerpt || st.metadata.summary)) ||
    st.excerpt ||
    st.summary ||
    "";

  return {
    id: st.id || null,
    slug: st.slug || "",
    url: st.url || "",
    headline: st.headline || "",
    subheadline: st.subheadline || "",
    excerpt: rawExcerpt,
    alternative: altHomeDef
      ? {
          home: {
            default: {
              headline: altHomeDef.headline || null,
              "hero-image": altHero
                ? {
                    "hero-image-s3-key": altHero["hero-image-s3-key"] || null,
                    "hero-image-metadata": altHero["hero-image-metadata"] || null,
                    "hero-image-caption": altHero["hero-image-caption"] || null,
                    "hero-image-attribution": altHero["hero-image-attribution"] || null,
                  }
                : null,
            },
          },
        }
      : {},
    "story-template": st["story-template"] || "text",
    metadata: {
      "is-closed": Boolean(st.metadata && st.metadata["is-closed"]),
      excerpt: rawExcerpt,
    },
    "last-published-at": st["last-published-at"] || null,
    "published-at": st["published-at"] || null,
    "hero-image-s3-key": st["hero-image-s3-key"] || null,
    "hero-image-metadata": st["hero-image-metadata"] || null,
    "hero-image-caption": st["hero-image-caption"] || null,
    "hero-image-attribution": st["hero-image-attribution"] || null,
    "author-name": st["author-name"] || "",
    authors: Array.isArray(st.authors)
      ? st.authors.slice(0, 2).map((a) => ({
          name: a.name || "",
          slug: a.slug || "",
          bio: a.bio || "",
          "avatar-s3-key": a["avatar-s3-key"] || null,
          "avatar-url": a["avatar-url"] || null,
          "contributor-role": a["contributor-role"] || "",
        }))
      : [],
    fallbackImageKey,
    fallbackImageMeta,
  };
}

function compactCollection(node) {
  if (!node || typeof node !== "object") return null;
  const items = Array.isArray(node.items)
    ? node.items
        .map((it) => {
          if (!it || typeof it !== "object") return null;
          if (it.type === "collection") {
            return compactCollection(it);
          }
          if (it.type === "story" && it.story) {
            return {
              id: it.id || it.story.id || null,
              type: "story",
              story: compactStory(it.story),
            };
          }
          return null;
        })
        .filter(Boolean)
    : [];

  return {
    id: node.id || null,
    slug: node.slug || "",
    name: node.name || "",
    type: node.type || "collection",
    items,
  };
}

module.exports = async (req, res) => {
  res.setHeader("Access-Control-Allow-Origin", "*");
  res.setHeader("Access-Control-Allow-Methods", "GET, OPTIONS");

  if (req && req.method === "OPTIONS") {
    res.statusCode = 204;
    res.end();
    return;
  }

  const endpoint = getQueryParam(req, "endpoint").trim();

  try {
    if (endpoint === "home") {
      const json = await fetchUpstreamJson("https://www.prothomalo.com/route-data.json?path=%2F");
      const rawCollection = json && json.data && json.data.collection ? json.data.collection : null;
      if (!rawCollection || !Array.isArray(rawCollection.items)) {
        throw new Error("invalid_home_collection");
      }
      const navMenu = json && json.data && json.data.navigationMenu ? json.data.navigationMenu : null;
      const menuList =
        (navMenu && Array.isArray(navMenu.prothomaloMenuItems) && navMenu.prothomaloMenuItems) ||
        (navMenu && Array.isArray(navMenu.menuItems) && navMenu.menuItems) ||
        [];
      const tagsMenu = menuList.find((m) => m && m.title === "Trending Tags");
      const rawTags =
        tagsMenu &&
        Array.isArray(tagsMenu.children) &&
        tagsMenu.children[0] &&
        Array.isArray(tagsMenu.children[0].children)
          ? tagsMenu.children[0].children
          : [];
      const trendingTags = rawTags
        .map((t) => {
          const name = String((t && (t.name || t.title)) || "").trim();
          const url =
            (t && t.url) ||
            (t && t["tag-slug"]
              ? `https://www.prothomalo.com/topic/${encodeURIComponent(t["tag-slug"])}`
              : "");
          return { name, url };
        })
        .filter((t) => t.name && t.url)
        .slice(0, 20);
      sendJson(
        res,
        200,
        {
          ok: true,
          fetchedAt: new Date().toISOString(),
          collection: compactCollection(rawCollection),
          trendingTags,
        },
        "public, s-maxage=15, stale-while-revalidate=30"
      );
      return;
    }

    if (endpoint === "header") {
      const json = await fetchUpstreamJson(
        "https://services.prothomalo.com/qt-api/fetch-data/header-collection/headline,slug,url,hero-image-s3-key,alternative,story-template,metadata/3/bn",
        { Origin: "https://www.prothomalo.com", Referer: "https://www.prothomalo.com/" }
      );
      const rawItems = Array.isArray(json)
        ? json
        : json && Array.isArray(json.items)
        ? json.items
        : json && Array.isArray(json.data)
        ? json.data
        : [];
      const promos = rawItems
        .map((it) => compactStory(it && it.story ? it.story : it))
        .filter(Boolean)
        .slice(0, 3);
      sendJson(
        res,
        200,
        {
          ok: true,
          fetchedAt: new Date().toISOString(),
          promos,
        },
        "public, s-maxage=15, stale-while-revalidate=30"
      );
      return;
    }

    if (endpoint === "photo") {
      const storyPath = getQueryParam(req, "path").trim();
      if (!storyPath.startsWith("/") || !/^\/[a-z0-9/_-]+$/i.test(storyPath)) {
        sendJson(res, 400, { ok: false, error: "invalid_photo_path" });
        return;
      }
      const json = await fetchUpstreamJson(
        `https://www.prothomalo.com/route-data.json?path=${encodeURIComponent(storyPath)}`
      );
      const story = json && json.data && json.data.story ? json.data.story : null;
      if (!story) {
        throw new Error("invalid_photo_story");
      }
      const slides = [];
      for (const card of Array.isArray(story.cards) ? story.cards : []) {
        const els = card && Array.isArray(card["story-elements"]) ? card["story-elements"] : [];
        for (const el of els) {
          if (el && el.type === "image" && el["image-s3-key"]) {
            slides.push({
              title: el.title || el["image-caption"] || story.headline || "",
              caption: el.title || el["image-caption"] || story.headline || "",
              attribution: el["image-attribution"] || "",
              imageS3Key: el["image-s3-key"],
              metadata: el.metadata || el["image-metadata"] || null,
            });
          }
        }
      }
      sendJson(
        res,
        200,
        {
          ok: true,
          story: {
            headline: story.headline || "",
            slug: story.slug || storyPath.replace(/^\/+/, ""),
            url: story.url || `https://www.prothomalo.com${storyPath}`,
            slides,
          },
        },
        "public, s-maxage=60, stale-while-revalidate=120"
      );
      return;
    }

    if (endpoint === "districts") {
      const json = await fetchUpstreamJson("https://www.prothomalo.com/front-end/district-topics");
      sendJson(
        res,
        200,
        { ok: true, data: json },
        "public, s-maxage=3600, stale-while-revalidate=86400"
      );
      return;
    }

    sendJson(res, 400, { ok: false, error: "invalid_endpoint" });
  } catch (err) {
    sendJson(res, 502, {
      ok: false,
      error: err && err.message ? err.message : "upstream_error",
    });
  }
};
