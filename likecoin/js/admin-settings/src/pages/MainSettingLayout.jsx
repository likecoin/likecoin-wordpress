import { __ } from '@wordpress/i18n';
import { NavLink, Outlet } from 'react-router-dom';
import { canManageOptions } from '../appData';
import NavTabWrapper, { navLinkClasses } from '../components/NavTabWrapper';

function MainSettingLayout() {
  return (
    <>
      <NavTabWrapper>
        {canManageOptions && (
          <NavLink
            className={navLinkClasses}
            to=""
            end
          >
            {__('General', 'likecoin')}
          </NavLink>
        )}
        <NavLink
          className={navLinkClasses}
          to="about"
        >
          {__('About', 'likecoin')}
        </NavLink>
      </NavTabWrapper>
      <div className="lcp-nav-tab-panel">
        <Outlet />
      </div>
    </>
  );
}
export default MainSettingLayout;
