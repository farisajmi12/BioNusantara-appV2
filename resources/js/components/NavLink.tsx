import { Link } from "@inertiajs/react";
import type { ComponentProps } from "react";
import { forwardRef } from "react";

interface NavLinkCompatProps extends Omit<ComponentProps<typeof Link>, "className"> {
  className?: string;
}

const NavLink = forwardRef<HTMLAnchorElement, NavLinkCompatProps>(
  ({ className, href, ...props }, ref) => {
    return (
      <Link
        ref={ref}
        href={href}
        className={className}
        {...props}
      />
    );
  },
);

export { NavLink };
