package com.opga.security;

import com.opga.domain.Role;
import com.opga.domain.User;
import com.opga.domain.UserStatus;
import org.springframework.security.core.GrantedAuthority;
import org.springframework.security.core.authority.SimpleGrantedAuthority;
import org.springframework.security.core.userdetails.UserDetails;
import org.springframework.security.core.CredentialsContainer;

import java.util.Collection;
import java.util.List;

/** Session principal. It deliberately carries an id, never the password hash after login. */
public class AppUserPrincipal implements UserDetails, CredentialsContainer {

    private final Long id;
    private final String name;
    private final String email;
    private final String phone;
    private final Role role;
    private final UserStatus status;
    private String passwordHash;

    public AppUserPrincipal(Long id, String name, String email, String phone, Role role,
                            UserStatus status, String passwordHash) {
        this.id = id;
        this.name = name;
        this.email = email;
        this.phone = phone;
        this.role = role;
        this.status = status;
        this.passwordHash = passwordHash;
    }

    public static AppUserPrincipal from(User user, boolean includePassword) {
        return new AppUserPrincipal(user.getId(), user.getName(), user.getEmail(), user.getPhone(),
                user.getRole(), user.getStatus(), includePassword ? user.getPasswordHash() : null);
    }

    public Long id() {
        return id;
    }

    public String displayName() {
        return name;
    }

    public String email() {
        return email;
    }

    public String phone() {
        return phone;
    }

    public Role role() {
        return role;
    }

    public UserStatus status() {
        return status;
    }

    public boolean admin() {
        return role == Role.ADMIN;
    }

    @Override
    public Collection<? extends GrantedAuthority> getAuthorities() {
        return List.of(new SimpleGrantedAuthority("ROLE_" + role.name()));
    }

    @Override
    public String getPassword() {
        return passwordHash;
    }

    @Override
    public String getUsername() {
        return email;
    }

    @Override
    public boolean isAccountNonExpired() {
        return true;
    }

    @Override
    public boolean isAccountNonLocked() {
        return status == UserStatus.ACTIVE;
    }

    @Override
    public boolean isCredentialsNonExpired() {
        return true;
    }

    @Override
    public boolean isEnabled() {
        return status == UserStatus.ACTIVE;
    }

    @Override
    public void eraseCredentials() {
        this.passwordHash = null;
    }
}
