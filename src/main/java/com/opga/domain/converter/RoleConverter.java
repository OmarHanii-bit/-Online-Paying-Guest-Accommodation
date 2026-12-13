package com.opga.domain.converter;

import com.opga.domain.Role;
import jakarta.persistence.Converter;

@Converter(autoApply = true)
public class RoleConverter extends AbstractEnumConverter<Role> {
    public RoleConverter() {
        super(Role.class);
    }
}
