package com.opga.service.exception;

/** A user-visible business rule failure whose message is a translation key. */
public class BusinessException extends RuntimeException {

    public BusinessException(String messageKey) {
        super(messageKey);
    }
}
