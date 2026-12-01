<?php

namespace Aimeos\Admin\Mcp\Tool\Action;

use Aimeos\Admin\Mcp\Tools;
use Aimeos\MShop\Common\Item\Iface as ItemIface;


abstract class Base extends \Aimeos\Admin\Mcp\Tool
{
	/** Domains whose items are limited to the ones related to the current site tree */
	private const SITE_DOMAINS = ['order', 'subscription'];


	/**
	 * Restricts the filter to the items the user is allowed to view
	 *
	 * Shared items (e.g. prices, texts and media) require the read permission of the
	 * owning domain and sites must be within the site tree of the user.
	 */
	protected function addAccessFilter( \Aimeos\Base\Criteria\Iface $filter ) : void
	{
		Tools::restrict( $this->context, $this->manager(), $filter );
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
		// same rules as in the filter for searching items
		return Tools::readable( $this->context, $item );
	}


	/**
	 * @param iterable<ItemIface> $items
	 * @return array<int|string, ItemIface>
	 */
	protected function filterItems( iterable $items ) : array
	{
		// e.g. the path of a site contains the parent sites outside the site tree of the user
		return map( $items )->filter( fn( $item ) => Tools::visible( $this->context, $item ) )->all();
	}


	protected function resultDomain() : string
	{
		return $this->domain();
	}
}
