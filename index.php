<?php
// The path as the client sent it: still percent-encoded, without the query string.
$path = htmlspecialchars(explode("?", $_SERVER["REQUEST_URI"], 2)[0]);

// The client controls much of this, so escape it. Only & and <, which is enough between tags and
// keeps the => of print_r readable for curl.
function dump(array $values): string
{
    return str_replace(["&", "<"], ["&amp;", "&lt;"], print_r($values, true));
}

if (!str_contains($_SERVER["HTTP_USER_AGENT"] ?? "", "Chrom")) {
    ?>
    <pre id="Path">
        <?= $path . PHP_EOL ?>
    </pre>
    <pre id="Get">
        <?= dump($_GET) ?>
    </pre>
    <pre id="Post">
        <?= dump($_POST) ?>
    </pre>
    <pre id="Request">
        <?= dump($_REQUEST) ?>
    </pre>
    <?php
    return;
}
?>
<!doctype html>
<html lang="en">
<head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">

    <title>PHP Spit-back</title>
    <script>
        // Follow the theme of the browser or system, also when it changes while the page is open.
        const darkTheme = window.matchMedia("(prefers-color-scheme: dark)");
        const applyTheme = () => document.documentElement.dataset.bsTheme = darkTheme.matches ? "dark" : "light";
        applyTheme();
        darkTheme.addEventListener("change", applyTheme);
    </script>
    <style>
        /* Contrast targets in both themes: 7:1 for text (WCAG AAA), 3:1 for borders and focus outlines. */
        :root {
            --bs-border-color: #6c757d;
        }

        [data-bs-theme="dark"] {
            --bs-border-color: #8b949e;
        }

        .accordion-button:focus-visible {
            outline: 3px solid var(--bs-emphasis-color);
            outline-offset: -3px;
            box-shadow: none;
        }

        .phpinfo {
            overflow-x: auto;
        }

        .phpinfo table {
            width: 100%;
            margin-bottom: 1rem;
        }

        .phpinfo td, .phpinfo th {
            border: 1px solid var(--bs-border-color);
            padding: .25rem .5rem;
            font-size: .875rem;
            vertical-align: baseline;
            overflow-wrap: anywhere;
        }

        .phpinfo .e, .phpinfo .h {
            background-color: var(--bs-secondary-bg);
            font-weight: bold;
        }

        .phpinfo .e {
            width: 30%;
        }

        .phpinfo img {
            float: right;
        }

        .phpinfo a {
            color: inherit;
        }

        /* phpinfo() hard-codes some colours inline, which are unreadable in one theme or the other. */
        .phpinfo [style*="color"] {
            color: inherit !important;
            background-color: transparent !important;
        }
    </style>
</head>
<body>
<div class="container">
    <h1 class="display-4">PHP Spit-back</h1>
    <p class="lead text-break">Requested path: <span id="path" class="font-monospace"><?= $path ?></span></p>
    <div class="accordion" id="accordionPhpSpitBack">
        <div class="accordion-item">
            <h2 class="accordion-header" id="headingOne">
                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseGET"
                        aria-expanded="true" aria-controls="collapseGET">
                    $_GET
                </button>
            </h2>
            <div id="collapseGET" class="accordion-collapse collapse show" aria-labelledby="headingOne">
                <div class="accordion-body">
                    <pre><?= dump($_GET) ?></pre>
                </div>
            </div>
        </div>
        <div class="accordion-item">
            <h2 class="accordion-header" id="headingTwo">
                <button class="accordion-button" type="button" data-bs-toggle="collapse"
                        data-bs-target="#collapsePOST" aria-expanded="true" aria-controls="collapsePOST">
                    $_POST
                </button>
            </h2>
            <div id="collapsePOST" class="accordion-collapse collapse show" aria-labelledby="headingTwo">
                <div class="accordion-body">
                    <pre><?= dump($_POST) ?></pre>
                </div>
            </div>
        </div>
        <div class="accordion-item">
            <h2 class="accordion-header" id="headingReq">
                <button class="accordion-button" type="button" data-bs-toggle="collapse"
                        data-bs-target="#collapseReq" aria-expanded="true" aria-controls="collapseReq">
                    $_REQUEST
                </button>
            </h2>
            <div id="collapseReq" class="accordion-collapse collapse show" aria-labelledby="headingReq">
                <div class="accordion-body">
                    <pre><?= dump($_REQUEST) ?></pre>
                </div>
            </div>
        </div>
        <div class="accordion-item">
            <h2 class="accordion-header" id="headingENV">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                        data-bs-target="#collapseEnv" aria-expanded="false" aria-controls="collapseEnv">
                    $_ENV
                </button>
            </h2>
            <div id="collapseEnv" class="accordion-collapse collapse" aria-labelledby="headingENV">
                <div class="accordion-body">
                    <pre><?= dump($_ENV) ?></pre>
                </div>
            </div>
        </div>
        <div class="accordion-item">
            <h2 class="accordion-header" id="headingServ">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                        data-bs-target="#collapseServ" aria-expanded="false" aria-controls="collapseServ">
                    $_SERVER
                </button>
            </h2>
            <div id="collapseServ" class="accordion-collapse collapse" aria-labelledby="headingServ">
                <div class="accordion-body">
                    <pre><?= dump($_SERVER) ?></pre>
                </div>
            </div>
        </div>
        <div class="accordion-item">
            <h2 class="accordion-header" id="headingPhpInfo">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                        data-bs-target="#collapsePhpInfo" aria-expanded="false" aria-controls="collapsePhpInfo">
                    PHP Info
                </button>
            </h2>
            <div id="collapsePhpInfo" class="accordion-collapse collapse" aria-labelledby="headingPhpInfo">
                <div class="accordion-body">
                    <?php
                    // phpinfo() prints a whole HTML document, and its stylesheet would restyle this page. Keep only the body.
                    ob_start();
                    phpinfo();
                    $info = preg_replace('~^.*<body>|</body>.*$~s', '', ob_get_clean());
                    ?>
                    <div class="phpinfo"><?= $info ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu"
        crossorigin="anonymous"></script>
</body>
</html>
