import { __ } from '@wordpress/i18n';
import { createInterpolateElement, createElement } from '@wordpress/element';
import Link from '../components/Link';
import Banner from '../assets/w3p_banner.png';

function SponsorLikecoinPage() {
  const localizedIntroduction = createInterpolateElement(
    __(
      'Web3Press connects your WordPress site to <Bookstore/>, the decentralized bookstore from the LikeCoin community, and helps you preserve what you publish.',
      'likecoin',
    ),
    {
      Bookstore: createElement(Link, {
        text: __('3ook.com', 'likecoin'),
        linkAddress: 'https://3ook.com',
      }),
    },
  );
  const localizedWeb3Introduction = createInterpolateElement(
    __(
      'Echoing <WordPress />, the vision of WordPress, Web3Press pushes one more step forward: the freedom to own what you write and read.',
      'likecoin',
    ),
    {
      WordPress: createElement(Link, {
        text: __('Democratise Publishing', 'likecoin'),
        linkAddress: 'https://wordpress.org/about/',
      }),
    },
  );

  return (
    <div className="likecoin">
      <img src={Banner} alt={__('Web3Press banner', 'likecoin')} />
      <h2>{__('What is Web3Press?', 'likecoin')}</h2>
      <p>{localizedIntroduction}</p>
      <p>{localizedWeb3Introduction}</p>

      <hr />
      <h2>{__('Sponsor us on GitHub', 'likecoin')}</h2>
      <iframe
        className="lcp-github-sponsor-card"
        src="https://github.com/sponsors/likecoin/card"
        title="Sponsor likecoin"
        height="150"
        width="100%"
        style={{ maxWidth: '660px' }}
      />
    </div>
  );
}

export default SponsorLikecoinPage;
