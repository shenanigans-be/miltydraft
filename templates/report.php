<?php
    /**
     * Standalone version of a draft, meant to be downloaded.
     * Styles, scripts and data are inlined so it keeps working after the draft is deleted;
     * only the images and webfonts are still loaded from the web.
     *
     * @var \App\Draft\Draft $draft
     */

    use App\Draft\DraftId;

    $createdOn = DraftId::fromString($draft->id)->lifespan()?->createdOn;

    // generate-map.js puts player names in the html as is, so they need to be escaped beforehand
    $mapData = $draft->toArray();
    foreach ($mapData['draft']['players'] as $id => $player) {
        $mapData['draft']['players'][$id]['name'] = esc($player['name']);
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $draft->settings->name ?> | TI4 - Milty Draft</title>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+Pro:ital,wght@0,300;0,600;1,300&family=Staatliches&display=swap" rel="stylesheet">
    <style>
        <?= str_replace('../img/', url('img/'), file_get_contents('css/style.css')) ?>

        section { margin-bottom: 60px; }
        table { width: 100%; border-collapse: collapse; }
        th, td {
            padding: 10px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.2);
            font-family: 'Source Sans Pro', sans-serif;
            text-align: left;
            vertical-align: top;
        }
        th, strong { font-weight: 600; }
        ol, ul { padding-left: 1.5em; font-family: 'Source Sans Pro', sans-serif; }
        th, td, li, strong { color: #16232c; }
        .created { text-align: center; }

        #report-config p {
            display: flex;
            gap: 10px;
            margin: 0;
            padding: 6px 10px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.2);
        }
        #report-config label, #report-config strong { width: 50%; padding: 0; font-size: 1em; }
        #report-config hr { display: none; }

        @media (prefers-color-scheme: dark) {
            th, td, li, strong { color: #FEFCF8; }
            th, td, #report-config p { border-color: rgba(255, 255, 255, 0.3); }
        }

        @media print {
            h1, h2, #tts-string { display: block !important; }
        }
    </style>
</head>

<body>
    <div class="container">
        <h1><?= $draft->settings->name ?></h1>
        <h2>Milty Draft</h2>

        <div class="content-wrap">
            <p class="created">
                <?php if ($createdOn != null) : ?>
                    Created on <?= $createdOn->format('F j, Y') ?>.
                <?php endif; ?>
                <?= $draft->isDone ? 'This draft was completed.' : 'This draft was never completed.' ?>
            </p>

            <section id="report-players">
                <h3>Players</h3>
                <table>
                    <tr>
                        <th>Player</th>
                        <th>Position</th>
                        <th>Faction</th>
                        <th>Slice</th>
                    </tr>
                    <?php foreach ($draft->players as $player) : ?>
                        <tr>
                            <td><?= esc($player->name) ?><?= $player->team !== null ? ' [Team ' . esc($player->team) . ']' : '' ?></td>
                            <?php foreach ([\App\Draft\PickCategory::POSITION, \App\Draft\PickCategory::FACTION, \App\Draft\PickCategory::SLICE] as $category) : ?>
                                <?php $picked = $player->getPick($category); ?>
                                <td><?= $picked !== null ? esc((new \App\Draft\Pick($player->id, $category, $picked))->description()) : '-' ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </section>

            <section id="report-log">
                <h3>Log</h3>
                <?php if ($draft->log == []) : ?>
                    <p>Nothing was picked.</p>
                <?php else : ?>
                    <ol>
                        <?php foreach ($draft->log as $pick) : ?>
                            <li><strong><?= esc($draft->playerById($pick->playerId)->name) ?></strong> picked <strong><?= esc($pick->description()) ?></strong></li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </section>

            <section id="report-map">
                <h3>Map</h3>
                <div class="map-container">
                    <div class="map-offset">
                        <div id="map-wrap" class="map"></div>
                    </div>
                </div>

                <h3>Slices in speaker order</h3>
                <div id="mapslices-wrap"></div>

                <h3>Tiles</h3>
                <p id="tile-gather"></p>
                <h3>TTS Map String</h3>
                <p id="tts-string"></p>
            </section>

            <section id="report-slices">
                <h3>Available slices</h3>
                <table>
                    <tr>
                        <th>Slice</th>
                        <th>Tiles</th>
                        <th>Total (resources / influence)</th>
                        <th>Optimal (resources / influence)</th>
                    </tr>
                    <?php foreach ($draft->slicePool as $i => $slice) : ?>
                        <tr>
                            <td>Slice <?= $i + 1 ?></td>
                            <td>
                                <?php foreach ($slice->tiles as $tile) : ?>
                                    <?= $tile->id ?><?= $tile->planets != [] ? ': ' . esc(implode(', ', array_map(fn ($planet) => $planet->name, $tile->planets))) : '' ?><br />
                                <?php endforeach; ?>
                            </td>
                            <td><?= $slice->totalResources ?> / <?= $slice->totalInfluence ?></td>
                            <td><?= $slice->optimalResources ?> / <?= $slice->optimalInfluence ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </section>

            <section id="report-factions">
                <h3>Available factions</h3>
                <ul>
                    <?php foreach ($draft->factionPool as $faction) : ?>
                        <?php // the data attributes are used by generate-map.js to look up home systems ?>
                        <li data-faction="<?= esc($faction->name) ?>" data-homesystem="<?= esc($faction->homesystem()) ?>"><?= esc($faction->name) ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <section id="report-config">
                <?php require 'templates/draft-config.php'; ?>
            </section>
        </div>
    </div>

    <script><?= file_get_contents('js/vendor.js') ?></script>
    <script>
        window.draft = <?= json_encode($mapData, JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
        window.routes = { "tile_images": "<?= url('img/tiles') ?>" };

        // lives in draft.js on the website
        function ordinal(number) {
            const ends = ['th', 'st', 'nd', 'rd', 'th', 'th', 'th', 'th', 'th', 'th'];

            return number + (number % 100 >= 11 && number % 100 <= 13 ? 'th' : ends[number % 10]);
        }
    </script>
    <script><?= file_get_contents('js/generate-map.js') ?></script>
    <script>generate_map();</script>
</body>

</html>
