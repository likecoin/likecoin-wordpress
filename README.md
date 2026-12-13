# Web3Press WordPress Plugin By LikeCoin

[![WordPress plugin downloads](https://img.shields.io/wordpress/plugin/dt/likecoin.svg)](https://wordpress.org/plugins/likecoin/)
[![WordPress plugin rating](https://img.shields.io/wordpress/plugin/r/likecoin.svg)](https://wordpress.org/plugins/likecoin/)
[![WordPress plugin version](https://img.shields.io/wordpress/plugin/v/likecoin.svg)](https://wordpress.org/plugins/likecoin/)
[![WordPress version tested](https://img.shields.io/wordpress/v/likecoin.svg)](https://wordpress.org/plugins/likecoin/)
[![CI](https://github.com/likecoin/likecoin-wordpress/actions/workflows/ci.yml/badge.svg)](https://github.com/likecoin/likecoin-wordpress/actions/workflows/ci.yml)

## Important Migration Notice

**This plugin is transitioning from liker.land to 3ook.com** - the next evolution of decentralized bookstore technology.

### What's Changing:
- **Read-Only State**: The plugin will enter read-only mode during the migration preparation
- **No More NFT Publishing**: All publish to ISCN and NFT functions have been removed
- **Widget Migration**: LikeCoin buttons and NFT widgets will migrate to 3ook.com widgets
- **New Features**: Display book collections from 3ook.com or recommend specific books

### What Still Works:
- Control display settings for LikeCoin buttons and NFT widgets
- Update ISCN ID and Arweave ID for posts
- Assign Liker ID to site or post (will be removed in next version)
- Internet Archive integration and payment pointer functions

### About 3ook.com:
3ook.com is a decentralized bookstore running on EVM blockchain - the next evolution of liker.land. Like its predecessor, it focuses on empowering creators and building decentralized communities around content.

## Development Setup

The suggested way of development environment is docker based. This guide will
assume you have Docker Community Edition 18+ installed. Please download at
[https://store.docker.com](https://store.docker.com) and follow the
installation instruction.

``` bash
# Build the docker images, run it for the first time or you have dependency updates
docker-compose build

# Run the dev env
docker-compose up

# Install nodejs dependencies
# npm install
```

## JavaScript Development
Requires Node.js 22 or newer.
``` bash
npm ci

# Rebuild the admin settings page in watch mode
npm run dev:admin:settings

# Build everything before committing; the built files in likecoin/assets are committed
npm run build

# Lint JS and CSS
npm run lint
```

## PHP Development
``` bash
composer install

# Check the WordPress coding standard and PHP 7.4+ compatibility
composer run lint
```
