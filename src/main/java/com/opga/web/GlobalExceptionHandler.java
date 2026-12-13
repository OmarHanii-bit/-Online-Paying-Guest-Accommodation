package com.opga.web;

import com.opga.service.StorageService;
import com.opga.service.exception.BusinessException;
import com.opga.service.exception.ForbiddenException;
import com.opga.service.exception.NotFoundException;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;
import org.springframework.http.HttpStatus;
import org.springframework.security.access.AccessDeniedException;
import org.springframework.web.bind.annotation.ControllerAdvice;
import org.springframework.web.bind.annotation.ExceptionHandler;
import org.springframework.web.servlet.ModelAndView;

@ControllerAdvice
public class GlobalExceptionHandler {

    private static final Logger log = LoggerFactory.getLogger(GlobalExceptionHandler.class);

    @ExceptionHandler(NotFoundException.class)
    public ModelAndView notFound(NotFoundException exception) {
        return page("error/404", HttpStatus.NOT_FOUND, exception.getMessage());
    }

    @ExceptionHandler({ForbiddenException.class, AccessDeniedException.class})
    public ModelAndView forbidden(Exception exception) {
        return page("error/403", HttpStatus.FORBIDDEN, exception.getMessage());
    }

    @ExceptionHandler({BusinessException.class, StorageService.UploadException.class})
    public ModelAndView badRequest(RuntimeException exception) {
        return page("error/400", HttpStatus.BAD_REQUEST, exception.getMessage());
    }

    @ExceptionHandler(Exception.class)
    public ModelAndView unexpected(Exception exception) {
        log.error("Unhandled application error", exception);
        return page("error/500", HttpStatus.INTERNAL_SERVER_ERROR, null);
    }

    private ModelAndView page(String view, HttpStatus status, String message) {
        ModelAndView model = new ModelAndView(view, status);
        model.addObject("errorMessage", message);
        return model;
    }
}
