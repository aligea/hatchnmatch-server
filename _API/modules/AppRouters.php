<?php

/*
 *
 * If server under maintenance then only index can access
 *
 *
 */
$app = \Slim\Slim::getInstance();

$app->map('/', 'Controller::index')->via('GET', 'POST', 'OPTIONS');
$app->map('/playerdata', 'Controller::fetchPlayerData')->via('POST', 'GET');
$app->map('/update-username', 'Controller::updateUsername')->via('POST', 'GET');

$app->map('/incubator/open', 'Controller::openFreeIncubator')->via('POST', 'GET');
$app->map('/incubator/purchase', 'Controller::purchaseIncubator')->via('POST', 'GET');

$app->map('/checkcode', 'Controller::checkCode')->via('POST', 'GET');
$app->map('/lastcode', 'Controller::fetchLastCode')->via('POST', 'GET');

$app->map('/character/update', 'Controller::updateCharacter')->via('POST', 'GET');
$app->map('/character/info', 'Controller::infoCharacter')->via('POST', 'GET');

$app->map('/hatchingslot/purchase', 'Controller::purchaseHatchingSlot')->via('POST', 'GET');
$app->map('/hatchingslot/add', 'Controller::addIncubatorToSlot')->via('POST', 'GET');
$app->map('/hatchingslot/finishnow', 'Controller::hatchingSlotFinishNow')->via('POST', 'GET');
$app->map('/hatchingslot/open', 'Controller::openFinishedHatchingSlotIncubator')->via('POST', 'GET');

$app->map('/island/region-data', 'Island_Controller::fetchRegionData')->via('POST', 'GET');
$app->map('/island/do-farming', 'Island_Controller::doFarming')->via('POST', 'GET');
$app->map('/island/kill-char', 'Island_Controller::sendCharToHeaven')->via('POST', 'GET');
$app->map('/island/finishnow-farming', 'Island_Controller::finishNowFarming')->via('POST', 'GET');
$app->map('/island/collect-farming-reward', 'Island_Controller::colectFarmingReward')->via('POST', 'GET');

$app->map('/island/purchase-decoration', 'Island_Controller::purchasingDecoration')->via('POST', 'GET');
$app->map('/island/purchase-island', 'Island_Controller::purchasingIsland')->via('POST', 'GET');
$app->map('/island/fetch-speciality-char', 'Island_Controller::fetchSpecialityChar')->via('POST', 'GET');
$app->map('/island/claim-speciality', 'Island_Controller::claimingSpeciality')->via('POST', 'GET');

$app->map('/island/purchasefiveslot', 'Island_Controller::purchaseFiveInventorySlot')->via('POST', 'GET');
$app->map('/island/purchase-equipment', 'Island_Controller::purchasingEquipment')->via('POST', 'GET');
$app->map('/island/use-item-lifeinjection', 'Island_Controller::useItemLifeInjection')->via('POST', 'GET');
$app->map('/island/use-item-portal', 'Island_Controller::useItemPortal')->via('POST', 'GET');
$app->map('/island/use-item-explorer', 'Island_Controller::useItemExplorer')->via('POST', 'GET');
$app->map('/island/use-item-decoration', 'Island_Controller::useItemDecoration')->via('POST', 'GET');

//--
$app->map('/island/fetch-specific-player-decoration', 'Island_Controller::fetchSpecificPlayerDecoration')->via('POST', 'GET');

$app->map('/masterpiece/build', 'Masterpiece_Controller::buildMasterpiece')->via('POST', 'GET');
$app->map('/masterpiece/finishnow', 'Masterpiece_Controller::finishnowBuilding')->via('POST', 'GET');
$app->map('/masterpiece/claim', 'Masterpiece_Controller::claimReward')->via('POST', 'GET');

$app->map('/notification', 'Controller::fetchAllNotifications')->via('POST', 'GET');

$app->map('/shop/buy', 'Shop_Controller::buy')->via('POST', 'GET');
$app->map('/shop/coin', 'Shop_Controller::purchaseCoin')->via('POST', 'GET');

$app->map('/reward/fetchdata', 'RewardController::fetchRewardData')->via('POST', 'GET');
$app->map('/reward/ranking', 'RewardController::fetchRankingData')->via('POST', 'GET');

//$app->map('/delete-account', 'Controller::deleteAccount')->via('POST', 'GET');
$app->get('/data/:filename', 'Controller::fetchMasterData');

$app->map('/redeem/redeem', 'RedeemController::insertRedeem')->via('POST', 'GET');
$app->map('/redeem/phone', 'RedeemController::insertRedeemPhone')->via('POST', 'GET');
$app->map('/redeem/provider', 'RedeemController::getProvider')->via('POST', 'GET');
$app->map('/redeem/getphonedata', 'RedeemController::getDataPhoneRedeem')->via('POST', 'GET');
$app->map('/redeem/updatephonedata', 'RedeemController::setStatusPhoneRedeem')->via('POST', 'GET');

$app->map('/minigame/fetchdata', 'MinigameController::fetchData')->via('POST');
$app->map('/minigame/score', 'MinigameController::submitScore')->via('POST');
$app->map('/minigame/play', 'MinigameController::useEnergy')->via('POST');
$app->map('/minigame/refill', 'MinigameController::refillEnergy')->via('POST');
$app->map('/minigame/continue', 'MinigameController::continueWave')->via('POST');
$app->map('/minigame/rooted', 'MinigameController::checkIsDeviceRooted')->via('POST');
$app->map('/minigame/claim', 'MinigameController::claimReward')->via('POST');

$app->map('/minigame/timer', 'MinigameController::timer')->via('POST');
$app->map('/minigame/finish-wave', 'MinigameController::finishWave')->via('POST');

$app->map('/hnm/fetchdata', 'hnm_Controller::fetchData')->via('POST');
$app->map('/hnm/play', 'hnm_Controller::useEnergy')->via('POST');
$app->map('/hnm/refill', 'hnm_Controller::refillEnergy')->via('POST');
$app->map('/hnm/exchange', 'hnm_Controller::exchange')->via('POST');

$app->map('/hnm/matching', 'hnm_Controller::matching')->via('POST');
$app->map('/hnm/use-move', 'hnm_Controller::moving')->via('POST');
$app->map('/hnm/buy-move', 'hnm_Controller::buyMove')->via('POST');

$app->map('/hnm/get-helper', 'hnm_Controller::fetchHelper')->via('POST');
$app->map('/hnm/buy-helper', 'hnm_Controller::buyHelper')->via('POST');
$app->map('/hnm/use-helper', 'hnm_Controller::useHelper')->via('POST');
$app->map('/hnm/use-goldenhelper', 'hnm_Controller::goldenBonus')->via('POST');

$app->map('/ag/fetchdata', 'AttackGuard_Controller::fetchAttackGuardData')->via('POST');
$app->map('/ag/setguard', 'AttackGuard_Controller::setGuard')->via('POST');

$app->map('/promo', 'Controller::Promo')->via('POST', 'GET');

$app->map('/purchaseorder/test-account', 'PurchaseOrder::testAccount')->via('POST', 'GET');
$app->map('/purchaseorder/add', 'PurchaseOrder::addItemToBasket')->via('POST');
$app->map('/purchaseorder/basket', 'PurchaseOrder::fetchBasket')->via('POST');
$app->map('/purchaseorder/update-basket', 'PurchaseOrder::updateBasket')->via('POST');

$app->map('/purchaseorder/doku-notify', 'PurchaseOrder::onDokuNotify')->via('POST', 'GET');
$app->map('/purchaseorder/doku-review', 'PurchaseOrder::onDokuReview')->via('POST', 'GET');
$app->map('/purchaseorder/doku-identify', 'PurchaseOrder::onDokuIdentify')->via('POST', 'GET');



//$app->map('/send', 'XMI::TestSendMail')->via('POST', 'GET');

//$app->map('/iap/log', 'IAPReceipt::writeReceipt')->via('POST', 'GET');
//$app->map('/validate/iap', 'ShopValidationController::validateProduct')->via('POST', 'GET');

$app->get('/:whatever', function($whatever) {
    die($whatever);
});
//MyDebugging::serverLog();