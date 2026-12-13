package com.opga.security;

import com.opga.repository.UserRepository;
import jakarta.servlet.FilterChain;
import jakarta.servlet.ServletException;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;
import org.springframework.security.authentication.UsernamePasswordAuthenticationToken;
import org.springframework.security.core.Authentication;
import org.springframework.security.core.context.SecurityContextHolder;
import org.springframework.security.web.context.SecurityContextHolderFilter;
import org.springframework.stereotype.Component;
import org.springframework.web.filter.OncePerRequestFilter;

import java.io.IOException;

/**
 * Re-reads the account on every request. A user blocked while signed in loses the session at
 * once, and a profile or role change is reflected without forcing a new login.
 */
@Component
public class AccountStatusFilter extends OncePerRequestFilter {

    private final UserRepository userRepository;

    public AccountStatusFilter(UserRepository userRepository) {
        this.userRepository = userRepository;
    }

    @Override
    protected void doFilterInternal(HttpServletRequest request, HttpServletResponse response,
                                    FilterChain filterChain) throws ServletException, IOException {
        Authentication authentication = SecurityContextHolder.getContext().getAuthentication();
        if (authentication != null && authentication.isAuthenticated()
                && authentication.getPrincipal() instanceof AppUserPrincipal principal) {
            var user = userRepository.findById(principal.id());
            if (user.isEmpty() || !user.get().isActive()) {
                SecurityContextHolder.clearContext();
                var session = request.getSession(false);
                if (session != null) {
                    session.invalidate();
                }
                response.sendRedirect(request.getContextPath() + "/login?blocked");
                return;
            }
            AppUserPrincipal fresh = AppUserPrincipal.from(user.get(), false);
            if (!fresh.getAuthorities().equals(principal.getAuthorities())
                    || !fresh.displayName().equals(principal.displayName())
                    || !fresh.email().equals(principal.email())) {
                var replacement = new UsernamePasswordAuthenticationToken(
                        fresh, null, fresh.getAuthorities());
                replacement.setDetails(authentication.getDetails());
                SecurityContextHolder.getContext().setAuthentication(replacement);
            }
        }
        filterChain.doFilter(request, response);
    }

    @Override
    protected boolean shouldNotFilter(HttpServletRequest request) {
        String path = request.getRequestURI().substring(request.getContextPath().length());
        return path.startsWith("/css") || path.startsWith("/js") || path.startsWith("/vendor")
                || path.startsWith("/images") || path.startsWith("/uploads")
                || path.equals("/favicon.ico");
    }
}
