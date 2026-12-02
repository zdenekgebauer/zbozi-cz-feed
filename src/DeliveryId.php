<?php

declare(strict_types=1);

namespace ZdenekGebauer\ZboziCzFeed;

/**
 * Allowed DELIVERY_ID values (pickup points and couriers).
 *
 * @see https://napoveda.sklik.cz/reklamy/xml-feed/specifikace/#DELIVERY
 */
enum DeliveryId: string
{
    case ALZABOX = 'ALZABOX';

    case BALIKOVNA_NA_ADRESU = 'BALIKOVNA_NA_ADRESU';

    case CESKA_POSTA = 'CESKA_POSTA';

    case CESKA_POSTA_BALIKOVNA = 'CESKA_POSTA_BALIKOVNA';

    case CESKA_POSTA_NA_POSTU = 'CESKA_POSTA_NA_POSTU';

    case DACHSER = 'DACHSER';

    case DB_SCHENKER = 'DB_SCHENKER';

    case DHL = 'DHL';

    case DPD = 'DPD';

    case DPD_PICKUP = 'DPD_PICKUP';

    case DSV = 'DSV';

    case EMONS = 'EMONS';

    case FEDEX = 'FEDEX';

    case FOFR = 'FOFR';

    case GEBRUDER_WEISS = 'GEBRUDER_WEISS';

    case GEIS = 'GEIS';

    case GLS = 'GLS';

    case GLS_PARCELSHOP = 'GLS_PARCELSHOP';

    case HDS = 'HDS';

    case HELICAR = 'HELICAR';

    case IN_TIME_KURYR = 'IN_TIME_KURYR';

    case KURYR_123 = '123_KURYR';

    case LAGERMAX = 'LAGERMAX';

    case MESSENGER = 'MESSENGER';

    case NAS_KURYR = 'NAS_KURYR';

    case ONE_COURIER = 'ONE_COURIER';

    case ONE_POINT = 'ONE_POINT';

    case PPL = 'PPL';

    case PPL_PARCELSHOP = 'PPL_PARCELSHOP';

    case RABEN_LOGISTICS = 'RABEN_LOGISTICS';

    case RHENUS = 'RHENUS';

    case TNT = 'TNT';

    case TOPTRANS = 'TOPTRANS';

    case TOPTRANS_DEPO = 'TOPTRANS_DEPO';

    case UPS = 'UPS';

    case VLASTNI_PREPRAVA = 'VLASTNI_PREPRAVA';

    case VLASTNI_VYDEJNI_MISTA = 'VLASTNI_VYDEJNI_MISTA';

    case ZASILKOVNA = 'ZASILKOVNA';

    case ZASILKOVNA_NA_ADRESU = 'ZASILKOVNA_NA_ADRESU';
}
