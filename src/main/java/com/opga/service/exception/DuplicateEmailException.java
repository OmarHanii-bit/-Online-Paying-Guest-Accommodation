package com.opga.service.exception;

public class DuplicateEmailException extends BusinessException {

    public DuplicateEmailException(String messageKey) {
        super(messageKey);
    }
}
