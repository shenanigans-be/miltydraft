<?php
    /** @var \App\Draft\Draft $draft */
?>
<h3>Configuration used</h3>

<p>
    <label>Number of Players:</label> <strong><?= count($draft->players) ?></strong>
</p>
<p>
    <label>Use preset Draft Order:</label> <strong><?= yesno($draft->settings->presetDraftOrder) ?></strong>
</p>
<p>
    <label>Number of Slices:</label> <strong><?= $draft->settings->numberOfSlices ?></strong>
</p>
<p>
    <label>Number of Factions:</label> <strong><?= $draft->settings->numberOfFactions ?></strong>
</p>
<p>
    <label>Faction sets included:</label> <strong><?= implode("<br />", $draft->settings->factionSetNames()) ?></strong>
</p>
<p>
    <label>Tile sets included:</label> <strong><?= implode("<br />", $draft->settings->tileSetNames()) ?></strong>
</p>
<p>
    <label>Include Council Keleres:</label> <strong><?= yesno($draft->settings->includeCouncilKeleresFaction) ?></strong>
</p>
<p>
    <label>Minimum 2 alpha & beta wormholes:</label> <strong><?= yesno($draft->settings->minimumTwoAlphaAndBetaWormholes) ?></strong>
</p>
<p>
    <label>Minimum amount of legendary planets:</label> <strong><?= $draft->settings->minimumLegendaryPlanets ?></strong>
</p>
<p>
    <label>Max. 1 wormhole per slice:</label> <strong><?= yesno($draft->settings->maxOneWormholesPerSlice) ?></strong>
</p>
<hr />
<p>
    <label>Minimum Optimal Influence:</label> <strong><?= $draft->settings->minimumOptimalInfluence ?></strong>
</p>
<p>
    <label>Minimum Optimal Resources:</label> <strong><?= $draft->settings->minimumOptimalResources ?></strong>
</p>

<p>
    <label>Minimum Optimal Total:</label> <strong><?= $draft->settings->minimumOptimalTotal ?></strong>
</p>

<p>
    <label>Maximum Optimal Total:</label> <strong><?= $draft->settings->maximumOptimalTotal  ?></strong>
</p>

<p>
    <label>Custom Factions:</label> <strong>
        <?php if ($draft->settings->customFactions != null) : ?>
            <?= esc(implode(', ', $draft->settings->customFactions)) ?>
        <?php else : ?>
            no
        <?php endif; ?>
    </strong>
</p>
<p>
    <label>Custom Slices:</label> <strong>
        <?php if ($draft->settings->customSlices != null) : ?>
            <?php foreach ($draft->settings->customSlices as $slice) : ?>
                <?= esc(implode(',', $slice)) ?><br />
            <?php endforeach; ?>
        <?php else : ?>
            no
        <?php endif; ?>
    </strong>
</p>
<p>
    <label>Seed:</label> <strong><?= $draft->settings->seed->getValue() ?></strong>
</p>
<p>
    <label>Slices Generated:</label>
    <strong>
        <?php foreach ($draft->slicePool as $slice_id => $slice) : ?>
            <?= implode(',', $slice->tileIds()); ?><br />
        <?php endforeach; ?>
    </strong>
</p>
<?php if ($draft->settings->allianceMode) : ?>
    <hr />
    <h3>Alliance Configuration</h3>
    <p>
        <label>Team Creation:</label> <strong><?= ucfirst($draft->settings->allianceTeamMode->value) ?></strong>
    </p>
    <p>
        <label>Force Teammates Position:</label> <strong><?= ucfirst($draft->settings->allianceTeamPosition->value) ?></strong>
    </p>
    <p>
        <label>Force Team Double Picks:</label> <strong><?= yesno($draft->settings->allianceForceDoublePicks) ?></strong>
    </p>
<?php endif; ?>
