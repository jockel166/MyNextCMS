<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="1.0" xmlns:xsl="http://www.w3.org/1999/XSL/Transform">
  <xsl:output method="html" version="5.0" encoding="UTF-8" indent="yes"/>
  <xsl:template match="/">
    <html lang="de">
      <head>
        <meta charset="UTF-8"/>
        <meta name="viewport" content="width=device-width, initial-scale=1"/>
        <title><xsl:value-of select="/rss/channel/title"/> – RSS-Feed</title>
        <style>
          *, *::before, *::after { box-sizing: border-box; }
          body {
            margin: 0;
            padding: 22px 16px 44px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 14px;
            line-height: 1.55;
            background: #0d1320;
            color: #e2e8f0;
          }
          .wrap { max-width: 820px; margin: 0 auto; }
          .top-banner {
            background: linear-gradient(180deg, rgba(180, 83, 9, 0.24) 0%, rgba(120, 53, 15, 0.16) 100%);
            border: 1px solid rgba(245, 158, 11, 0.34);
            border-radius: 9px;
            padding: 13px 16px;
            margin-bottom: 18px;
          }
          .top-banner-text {
            font-size: 12.5px;
            color: #fed7aa;
            margin-bottom: 9px;
          }
          .top-banner-text strong { color: #fb923c; }
          .actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
          }
          .btn {
            display: inline-flex;
            align-items: center;
            padding: 6px 13px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #334155;
            background: #1e293b;
            color: #e2e8f0;
            font-family: inherit;
          }
          .btn:hover { background: #293548; border-color: #475569; }
          .btn-orange {
            background: #ea580c;
            border-color: #f97316;
            color: #ffffff;
          }
          .btn-orange:hover { background: #c2410c; }
          .head-block {
            padding: 4px 2px 16px;
            border-bottom: 1px solid #1e293b;
            margin-bottom: 14px;
          }
          .title-row {
            display: flex;
            align-items: center;
            gap: 9px;
            flex-wrap: wrap;
            margin-bottom: 5px;
          }
          .rss-badge {
            display: inline-flex;
            align-items: center;
            padding: 2px 7px;
            border-radius: 4px;
            background: #ea580c;
            color: #ffffff;
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
          }
          h1 {
            margin: 0;
            font-size: 20px;
            font-weight: 800;
            color: #f8fafc;
            line-height: 1.25;
          }
          .sub {
            margin: 0 0 6px;
            font-size: 12.5px;
            color: #94a3b8;
          }
          .meta {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            font-size: 11.5px;
            color: #64748b;
          }
          .meta strong { color: #cbd5e1; }
          .meta a { color: #60a5fa; text-decoration: none; }
          .meta a:hover { text-decoration: underline; }
          .items { display: flex; flex-direction: column; gap: 11px; }
          .item {
            background: #141c2b;
            border: 1px solid #1f2b40;
            border-radius: 9px;
            padding: 15px 18px;
            transition: border-color 0.14s ease;
          }
          .item:hover { border-color: #334155; }
          .item-title {
            margin: 0 0 4px;
            font-size: 14.5px;
            font-weight: 700;
            line-height: 1.3;
          }
          .item-title a { color: #f1f5f9; text-decoration: none; }
          .item-title a:hover { color: #60a5fa; }
          .item-date {
            font-size: 11px;
            color: #64748b;
            margin-bottom: 8px;
          }
          .item-desc {
            margin: 0 0 10px;
            font-size: 12.5px;
            color: #cbd5e1;
            line-height: 1.5;
          }
          .item-more {
            font-size: 12px;
            font-weight: 600;
            color: #60a5fa;
            text-decoration: none;
          }
          .item-more:hover { text-decoration: underline; }
          .empty {
            background: #141c2b;
            border: 1px solid #1f2b40;
            border-radius: 9px;
            padding: 22px;
            text-align: center;
            color: #94a3b8;
          }
        </style>
      </head>
      <body>
        <div class="wrap">
          <div class="top-banner">
            <div class="top-banner-text">
              <strong>RSS-Feed:</strong> Um diesen Feed zu abonnieren, kopiere die Adresse in deinen RSS-Reader.
            </div>
            <div class="actions">
              <button type="button" class="btn btn-orange" id="mncCopyFeedBtn">Feed-URL kopieren</button>
              <a class="btn" href="/rss-feeds">Alle RSS-Feeds</a>
              <a class="btn">
                <xsl:attribute name="href"><xsl:value-of select="/rss/channel/link"/></xsl:attribute>
                Zur Website
              </a>
            </div>
          </div>

          <header class="head-block">
            <div class="title-row">
              <span class="rss-badge">RSS 2.0</span>
              <h1><xsl:value-of select="/rss/channel/title"/></h1>
            </div>
            <xsl:if test="string-length(normalize-space(/rss/channel/description)) &gt; 0">
              <p class="sub"><xsl:value-of select="/rss/channel/description"/></p>
            </xsl:if>
            <div class="meta">
              <span>Eintr&#228;ge: <strong><xsl:value-of select="count(/rss/channel/item)"/></strong></span>
              <xsl:if test="string-length(normalize-space(/rss/channel/lastBuildDate)) &gt; 0">
                <span>Aktualisiert: <xsl:value-of select="/rss/channel/lastBuildDate"/></span>
              </xsl:if>
              <a>
                <xsl:attribute name="href"><xsl:value-of select="/rss/channel/link"/></xsl:attribute>
                <xsl:value-of select="/rss/channel/link"/>
              </a>
            </div>
          </header>

          <xsl:choose>
            <xsl:when test="count(/rss/channel/item) &gt; 0">
              <section class="items">
                <xsl:for-each select="/rss/channel/item">
                  <article class="item">
                    <h2 class="item-title">
                      <a>
                        <xsl:attribute name="href"><xsl:value-of select="link"/></xsl:attribute>
                        <xsl:value-of select="title"/>
                      </a>
                    </h2>
                    <div class="item-date">
                      <xsl:value-of select="pubDate"/>
                      <xsl:if test="string-length(normalize-space(category)) &gt; 0">
                        &#160;&#183;&#160;<xsl:value-of select="category"/>
                      </xsl:if>
                    </div>
                    <xsl:if test="string-length(normalize-space(description)) &gt; 0">
                      <p class="item-desc"><xsl:value-of select="description"/></p>
                    </xsl:if>
                    <a class="item-more">
                      <xsl:attribute name="href"><xsl:value-of select="link"/></xsl:attribute>
                      Beitrag &#246;ffnen &#8594;
                    </a>
                  </article>
                </xsl:for-each>
              </section>
            </xsl:when>
            <xsl:otherwise>
              <div class="empty">In diesem RSS-Feed sind derzeit noch keine Eintr&#228;ge vorhanden.</div>
            </xsl:otherwise>
          </xsl:choose>
        </div>
        <script><![CDATA[
          (function () {
            var u = window.location.href;
            var btn = document.getElementById('mncCopyFeedBtn');
            if (btn) {
              btn.addEventListener('click', function () {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                  navigator.clipboard.writeText(u).then(function () {
                    btn.textContent = 'Feed-URL kopiert ✓';
                    setTimeout(function () { btn.textContent = 'Feed-URL kopieren'; }, 2200);
                  });
                } else {
                  window.prompt('Feed-URL zum Kopieren:', u);
                }
              });
            }
          })();
        ]]></script>
      </body>
    </html>
  </xsl:template>
</xsl:stylesheet>
