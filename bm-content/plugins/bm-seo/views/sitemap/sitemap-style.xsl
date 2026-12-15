<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="1.0"
    xmlns:html="http://www.w3.org/TR/REC-html40"
    xmlns:xsl="http://www.w3.org/1999/XSL/Transform"
    xmlns:sitemap="http://www.sitemaps.org/schemas/sitemap/0.9">

<xsl:output method="xml" indent="yes" encoding="UTF-8"/>
<xsl:template match="/">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <title>Google Sitemap File for: </title>
    <style type="text/css">
        *,
        *:before,
        *:after {
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
            font-size: 14px;
        }
        th, td { 
            padding: 10px; 
        }
        a { 
            color: #0077cc; 
            text-decoration: none; 
        }
        h1, h2, h3 {
            margin: 0;
            font-weight: bold;
        }
        h1 { font-size: 20px; }
        h2 { font-size: 16px; color: #707070; }
        h3 { font-size: 16px; color: #000000; }
        .bm-table-responsive {
            overflow-x: auto;
            margin: .5rem 0
        }
        .bm-head th{ 
            font-weight: bold; 
            font-size: 14px; 
            background-color: #f2f2f2; 
            text-align: left; 
            padding-right: 24px;
        }
        .bm-head th:not(:empty):hover {
            color: blue;
            cursor: pointer;
        }
        p.bm-description { 
            font-size: 14px; 
            margin-top: 0; 
            margin-bottom: 0.5rem; 
        }
        .bm-data {
            border-collapse: collapse;
            border: 1px solid #b0b0b0;
        }
        .bm-data th, .bm-data td {
            border: 1px solid #b0b0b0;    /* Viền cho từng ô bên trong */
        }
        .bm-data tr:nth-child(even) { 
            background-color: #f9f9f9; 
        }
        .bm-data td {
            padding: 3px;
        }
        .sortup, .sortdown {
            color: blue;
            white-space: pre;
            position: relative;
        }
        .sortup::after, .sortdown::after {
            content: '';
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            right: 14px;
            vertical-align: middle;
            border-left: 4px solid transparent;
            border-right: 4px solid transparent;
        }
        .sortup::after {
            border-bottom: 4px solid;            
        }
        .sortdown::after {
            border-top: 4px solid;
        }
        .bm-copyright {
            width: 100%;
            padding: 16px;
            margin-top: 16px;
            border-top: 1px solid #e89305;
            color: #6F6F6F;
            text-align: center;
        }
    </style>
    <script type="text/javascript">
        <![CDATA[
            var hdrRows = 1;      // Số lượng dòng tiêu đề của bảng
            var numeric = '';   // Lưu chỉ số các cột chứa dữ liệu số
            var desc = '';      // Lưu chỉ số các cột sắp xếp giảm dần mặc định
            var html = '';      // Lưu chỉ số các cột chứa thẻ HTML cần loại bỏ khi lọc
            var freq = '';      // Lưu chỉ số cột Change Frequency (tần suất thay đổi)

            function initXsl(tabName, fileType) {
                hdrRows = 1;
                if (fileType == "sitemap") {
                    numeric = ".3."; desc = ".1."; html = ".0."; freq = ".2.";
                    initTable(tabName);
                    setSort(tabName, 3, 1);
                } else {
                    desc = ".1."; html = ".0.";
                    initTable(tabName);
                    setSort(tabName, 1, 1);
                }
                var theURL = document.getElementById("bm-name-sitemap");
                if(theURL) theURL.innerHTML += ' ' + location.href;
                document.title += ': ' + location.href;
                setCreateBy();
            }

            function initTable(tabName) {
                var theTab = document.getElementById(tabName);
                if(!theTab) return;
                for (var r = 0; r < hdrRows; r++) {
                    var colNum = 0;
                    for (var c = 0; c < theTab.rows[r].cells.length; c++, colNum++) {
                        var theCell = theTab.rows[r].cells[c];
                        if (theCell.colSpan < 2) {
                            var rTitle = theCell.textContent || theCell.innerText;
                            if (rTitle.trim() > "") {
                                theCell.title = "Change sort order for " + rTitle.trim();
                                var sortParams = 15;
                                if (numeric.indexOf("." + colNum + ".") > -1) sortParams -= 1;
                                if (desc.indexOf("." + colNum + ".") > -1) sortParams -= 2;
                                if (html.indexOf("." + colNum + ".") > -1) sortParams -= 4;
                                if (freq.indexOf("." + colNum + ".") > -1) sortParams -= 8;
                                
                                (function(c, cn, hr, sp) {
                                    c.onclick = function() { sortTable(c, cn, hr, sp); };
                                })(theCell, (colNum), hdrRows, sortParams);
                            }
                        } else {
                            colNum += theCell.colSpan - 1;
                        }
                    }
                }
            }

            function sortTable(theCell, colNum, hdrRows, sortParams) {
                var typnum = !(sortParams & 1);
                var sDir = !(sortParams & 2);
                var typhtml = !(sortParams & 4);
                var typfreq = !(sortParams & 8);
                
                var theTable = theCell.closest('table');
                var tBody = theTable.tBodies[0] || theTable;

                if (theTable.getAttribute('data-sCol') == colNum) {
                    sDir = !(theTable.getAttribute('data-sDir') === 'true');
                }
                
                // Reset classes
                var headerCells = theTable.rows[0].cells;
                for(var i=0; i<headerCells.length; i++) headerCells[i].className = '';

                theTable.setAttribute('data-sCol', colNum);
                theTable.setAttribute('data-sDir', sDir);
                theCell.className = sDir ? 'sortdown' : 'sortup';

                var tabOrd = [];
                var rows = Array.from(tBody.rows).slice(hdrRows);

                rows.forEach(function(row) {
                    var colCont = row.cells[colNum].innerHTML;
                    if (typhtml) colCont = colCont.replace(/<[^>]+>/g, '');
                    if (typnum) colCont = parseFloat(colCont) || 0;
                    if (typfreq) {
                        var freqMap = { "always": 0, "hourly": 1, "daily": 2, "weekly": 3, "monthly": 4, "yearly": 5, "never": 6 };
                        colCont = freqMap[colCont.toLowerCase().trim()] !== undefined ? freqMap[colCont.toLowerCase().trim()] : 7;
                    }
                    tabOrd.push({row: row, val: colCont});
                });

                tabOrd.sort(function(a, b) {
                    if (a.val === b.val) return 0;
                    var res = (a.val > b.val) ? 1 : -1;
                    return sDir ? -res : res;
                });

                tabOrd.forEach(function(item) {
                    tBody.appendChild(item.row);
                });
            }

            function setCreateBy() {
                var createBy = document.querySelector(".bm-create-by");
                if(createBy) {
                    createBy.innerHTML = location.host;
                    createBy.setAttribute("href", location.protocol + '//' + location.host);
                }
            }
            
            function setSort(tabName, colNum, sortDir) {
                var theTab = document.getElementById(tabName);
                if(!theTab) return;
                theTab.setAttribute('data-sCol', colNum);
                theTab.setAttribute('data-sDir', sortDir == 1);
                theTab.rows[0].cells[colNum].className = sortDir ? 'sortdown' : 'sortup';
            }
        // ]]>
    </script>
</head>
<body onload="initXsl('table0','sitemap');">
    <h1 id="bm-name-sitemap">Google Sitemap </h1>
    <h3>This Google Sitemap file was created by <a href="" target="_blank" class="bm-create-by"></a></h3>
    <h2>Number of URLs in this Google Sitemap: <xsl:value-of select="count(sitemap:urlset/sitemap:url)"/></h2>
    <p class="bm-description">Click on the table headers to change sorting.</p>
    <div class="bm-table-responsive">
        <table width="100%" class="bm-data" id="table0">
            <tr class="bm-head">
                <th>URL</th>
                <th>Last Modified</th>
                <th>Change Frequency</th>
                <th>Priority</th>
            </tr>
            <xsl:for-each select="sitemap:urlset/sitemap:url">
                <tr>
                    <td><a href="{sitemap:loc}" target="_blank" ref="nofollow"><xsl:value-of select="sitemap:loc"/></a></td>
                    <td>
                        <!-- Lấy Ngày (DD) -->
                        <xsl:value-of select="substring(sitemap:lastmod, 9, 2)"/>
                        <xsl:text>-</xsl:text>
                        <!-- Lấy Tháng (MM) -->
                        <xsl:value-of select="substring(sitemap:lastmod, 6, 2)"/>
                        <xsl:text>-</xsl:text>
                        <!-- Lấy Năm (YYYY) -->
                        <xsl:value-of select="substring(sitemap:lastmod, 1, 4)"/>
                        
                        <!-- Khoảng trắng và Giờ:Phút (HH:mm) -->
                        <xsl:text> </xsl:text>
                        <xsl:value-of select="substring(substring-after(sitemap:lastmod, 'T'), 1, 5)"/>
                    </td>
                    <td><xsl:value-of select="sitemap:changefreq"/></td>
                    <td><xsl:value-of select="sitemap:priority"/></td>
                </tr>
            </xsl:for-each>
        </table>
    </div>
    <div class="bm-copyright">
        <p style="margin: 0 0 8px;">
            Google Sitemaps: (c) 2005-2007 
            <a href="http://www.google.com">Google</a>
            - 
            <a href="http://www.google.com/webmasters/sitemaps/docs/en/about.html">About</a>
            - 
            <a href="http://www.google.com/webmasters/sitemaps/docs/en/faq.html">FAQ</a>
            - 
            <a href="http://groups-beta.google.com/group/google-sitemaps">Discussion</a>
            - 
            <a href="http://sitemaps.blogspot.com/">Blog</a>
        </p>
        <p style="margin: 0;">Google Sitemaps Stylesheets by: <a href="https://bmdev.com.vn" target="_blank">Bá Mão Developer</a></p>
    </div>
</body>
</html>
</xsl:template>
</xsl:stylesheet>