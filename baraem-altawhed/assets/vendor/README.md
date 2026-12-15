Libraries kept in the theme (never loaded from a CDN, so no outside server can change code that runs on the site).
Each was taken from its official package; the package's integrity (sha512 of the .tgz) is recorded here.

plyr/    Plyr 3.7.8 (MIT)        npm plyr@3.7.8                     sha512-yG/EHDobwbB/uP+4Bm6eUpJ93f8xxHjjk2dYcD1Oqpe1EcuQl5tzzw9Oq+uVAzd2lkM11qZfydSiyIpiB8pgdA==  (matches npm)
pdfjs/   PDF.js 4.4.168 (Apache-2.0) npm pdfjs-dist@4.4.168         sha512-MbkAjpwka/dMHaCfQ75RY1FXX3IewBVu6NGZOcxerRFlaBiIkZmUoR0jotX5VUzYZEXAGzSFtknWs5xRKliXPA==  (matches npm)
         build/pdf.min.mjs and build/pdf.worker.min.mjs, renamed .js (some hosts do not serve .mjs as JavaScript).
xlsx/    SheetJS 0.20.3 (Apache-2.0) cdn.sheetjs.com/xlsx-0.20.3/xlsx-0.20.3.tgz (SheetJS's own server; not on npm)
                                                                    sha512-oLDq3jw7AcLqKWH2AhCpVTZl8mf6X2YReP+Neh0SJUzV/BdZYjth94tG5toiMB1PPrYtxOCfaoUCkvtuH+3AJA==
         Replaces 0.18.5 (CVE-2023-30533 prototype pollution, CVE-2024-22363 ReDoS, on reading a crafted file).
tabler/  Tabler Icons webfont 3.19.0 (MIT) npm @tabler/icons-webfont@3.19.0 sha512-c3axiLTjFFbR+LCqGD4MkWSguIb3KdFacCrwVoytVEMAgqvg12YeqJ9b6EGbpnoHcvve5ZvN5kGJtBVV7r1SQw==  (matches npm)
         dist/tabler-icons.min.css and fonts/tabler-icons.woff2 only (every current browser reads woff2).
