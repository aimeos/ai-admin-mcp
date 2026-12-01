<?php

namespace Aimeos\Admin\Mcp\Tool\Action;

use Aimeos\Admin\Mcp\Exception;
use Aimeos\MShop\Common\Item\Iface as ItemIface;


abstract class Base extends \Aimeos\Admin\Mcp\Tool
{
	/** Domains whose items are limited to the ones related to the current site tree */
	private const SITE_DOMAINS = ['order', 'subscription'];


	/**
	 * Restricts the filter to the items the user is allowed to view
	 */
	protected function addAccessFilter( \Aimeos\Base\Criteria\Iface $filter ) : void
	{
		if( $this->domain() === 'locale/site' && ( $siteId = $this->userSiteId() ) !== '' ) {
			$filter->add( 'locale.site.siteid', '=~', $siteId );
		}

		// Items shared between domains (e.g. prices, texts and media) require the permission of the owning domain
		$key = str_replace( '/', '.', $this->domain() ) . '.domain';

		if( isset( $this->manager()->getSearchAttributes( false )[$key] ) )
		{
			$domains = array_keys( (array) $this->context->config()->get( 'admin/mcp/resource', [] ) );
			$allowed = array_filter( array_map( 'strval', $domains ), fn( $domain ) => $this->allowed( $domain, 'get' ) );

			$filter->add( $key, '==', array_merge( [''], $allowed ) );
		}
	}


	/**
	 * Returns the filter for retrieving the items of the manager
	 *
	 * Orders and subscriptions are inherited from parent sites, e.g. in marketplaces,
	 * so they are limited to the ones containing products of the current site tree.
	 */
	protected function filter() : \Aimeos\Base\Criteria\Iface
	{
		return $this->manager()->filter( false, in_array( $this->domain(), self::SITE_DOMAINS ) );
	}


	/**
	 * Returns the item for the given ID if it's within the items returned by filter()
	 *
	 * @param string $id Unique item ID
	 * @param array<int, string> $ref Domains of the related items to load
	 * @throws \Aimeos\MShop\Exception If no item is found, same as for get() of the managers
	 */
	protected function item( string $id, array $ref = [] ) : ItemIface
	{
		if( !in_array( $this->domain(), self::SITE_DOMAINS ) ) {
			return $this->manager()->get( $id, $ref );
		}

		$key = str_replace( '/', '.', $this->domain() ) . '.id';
		$filter = $this->filter()->add( $key, '==', $id )->slice( 0, 1 );

		if( $item = $this->manager()->search( $filter, $ref )->first() ) {
			return $item;
		}

		$msg = $this->context->translate( 'mshop', 'Item with ID "%2$s" in "%1$s" not found' );
		throw new \Aimeos\MShop\Exception( sprintf( $msg, $key, $id ), 404 );
	}


	protected function filterItem( ItemIface $item ) : ItemIface
	{
		if( $this->domain() === 'locale/site' && ( $siteId = $this->userSiteId() ) !== ''
			&& $item->getSiteId() !== '' && !str_starts_with( $item->getSiteId(), $siteId ) ) {
			throw new Exception( 'Forbidden', 403 );
		}

		$this->items()->permit( $item, 'get' );

		return $item;
	}


	/**
	 * @param iterable<ItemIface> $items
	 * @return array<int|string, ItemIface>
	 */
	protected function filterItems( iterable $items ) : array
	{
		$result = [];

		foreach( $items as $key => $item )
		{
			if( $this->domain() !== 'locale/site' || ( $siteId = $this->userSiteId() ) === ''
				|| $item->getSiteId() === '' || str_starts_with( $item->getSiteId(), $siteId ) ) {
				$result[$key] = $item;
			}
		}

		return $result;
	}


	protected function resultDomain() : string
	{
		return $this->domain();
	}


	protected function userSiteId() : string
	{
		return (string) $this->context->user()?->getSiteId();
	}
}
